<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\Purchase;
use App\Models\ShopSetting;
use App\Models\Supplier;
use App\Services\DocumentSequenceService;
use App\Services\GstEngineService;
use App\Services\StockLedgerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function index()
    {
        Gate::authorize('manage-purchases');

        $purchases = Purchase::withCount('items')
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(20);

        return view('purchases.index', compact('purchases'));
    }

    public function create()
    {
        Gate::authorize('manage-purchases');

        $products = Product::where('is_active', true)->orderBy('name')->get();
        $settings = ShopSetting::firstOrFail();
        $suppliers = Supplier::orderBy('name')->get(['id', 'name', 'gstin', 'state_code', 'phone']);

        return view('purchases.create', compact('products', 'settings', 'suppliers'));
    }

    public function store(
        Request $request,
        GstEngineService $gst,
        DocumentSequenceService $seq,
        StockLedgerService $stock
    ) {
        Gate::authorize('manage-purchases');

        $validated = $request->validate([
            'supplier_id'             => 'nullable|exists:suppliers,id',
            'supplier_name'           => 'required|string|max:255',
            'supplier_gstin'          => 'nullable|string|size:15',
            'supplier_invoice_no'     => 'required|string|max:50',
            'invoice_date'            => 'required|date',
            'paid_amount'             => 'nullable|numeric|min:0',
            'notes'                   => 'nullable|string',
            'items'                   => 'required|array|min:1',
            'items.*.product_id'      => 'required|exists:products,id',
            'items.*.unit_used'       => 'required|string|max:20',
            'items.*.quantity'        => 'required|numeric|min:0.001',
            'items.*.damaged_qty'     => 'nullable|numeric|min:0',
            'items.*.unit_cost'       => 'required|numeric|min:0',
            'items.*.gst_rate'        => 'required|numeric|in:0,5,12,18,28',
            'items.*.retail_price'    => 'nullable|numeric|min:0',
            'items.*.wholesale_price' => 'nullable|numeric|min:0',
        ]);

        $settings = ShopSetting::firstOrFail();
        $supplier = ! empty($validated['supplier_id']) ? Supplier::find($validated['supplier_id']) : null;
        $supplierGstin = ! empty($validated['supplier_gstin'])
            ? strtoupper(trim($validated['supplier_gstin']))
            : ($supplier?->gstin ? strtoupper(trim($supplier->gstin)) : null);
        $fallbackState = $supplier?->state_code ?: $settings->state_code;
        $supplierState = $gst->extractStateCode($supplierGstin, $fallbackState);
        $isIntraState = ($supplierState === $settings->state_code);
        $fy = $seq->getCurrentFy(Carbon::parse($validated['invoice_date']));

        if ($supplierGstin && Purchase::where('supplier_gstin', $supplierGstin)->where('supplier_invoice_no', $validated['supplier_invoice_no'])->exists()) {
            throw ValidationException::withMessages([
                'supplier_invoice_no' => "Invoice {$validated['supplier_invoice_no']} is already recorded for GSTIN {$supplierGstin}.",
            ]);
        }

        $purchase = DB::transaction(function () use ($validated, $supplierGstin, $supplierState, $isIntraState, $fy, $stock) {
            $taxableTotal     = 0.0;
            $cgstTotal        = 0.0;
            $sgstTotal        = 0.0;
            $igstTotal        = 0.0;
            $preparedItems    = [];
            $priceHistoryLogs = [];

            // Pre-lock all unique products ordered by id ASC to prevent deadlocks
            $productIds = collect($validated['items'])
                ->pluck('product_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->sort()
                ->values()
                ->all();

            $lockedProducts = Product::whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $runningStock = [];
            foreach ($lockedProducts as $pid => $prod) {
                $runningStock[$pid] = max(0.000, (float) $prod->current_stock);
            }

            foreach ($validated['items'] as $row) {
                $product = $lockedProducts->get((int) $row['product_id']);
                $factor = ($product->secondary_unit && $row['unit_used'] === $product->secondary_unit)
                    ? (float) $product->conversion_factor
                    : 1.000;

                $billedQty    = round((float) $row['quantity'], 3);
                $damagedQty   = min($billedQty, max(0.000, round((float) ($row['damaged_qty'] ?? 0), 3)));
                $acceptedQty  = round($billedQty - $damagedQty, 3);
                $baseQtyAdded = round($acceptedQty * $factor, 3);

                $unitCost = (float) $row['unit_cost'];
                $gstRate  = (float) $row['gst_rate'];

                // Tax & ITC are calculated on the billed supplier invoice quantity
                $taxable = round($billedQty * $unitCost, 2);
                $tax     = round($taxable * ($gstRate / 100), 2);

                if ($isIntraState) {
                    $cgst = round($tax / 2, 2);
                    $sgst = round($tax - $cgst, 2);
                    $igst = 0.00;
                } else {
                    $cgst = 0.00;
                    $sgst = 0.00;
                    $igst = $tax;
                }

                $lineTotal = round($taxable + $cgst + $sgst + $igst, 2);

                $taxableTotal += $taxable;
                $cgstTotal    += $cgst;
                $sgstTotal    += $sgst;
                $igstTotal    += $igst;

                // Capture OLD prices BEFORE updating the product
                $oldCost      = (float) $product->purchase_price;
                $oldRetail    = (float) $product->retail_price;
                $oldWholesale = (float) $product->wholesale_price;

                // Weighted average cost (in base unit), tracking repeated product lines
                $baseUnitCost = $factor > 0 ? round($unitCost / $factor, 2) : $unitCost;
                $oldStock     = $runningStock[$product->id];
                $newAvgCost   = ($oldStock + $baseQtyAdded) > 0
                    ? round((($oldStock * $oldCost) + ($baseQtyAdded * $baseUnitCost)) / ($oldStock + $baseQtyAdded), 2)
                    : $baseUnitCost;
                $runningStock[$product->id] = round($oldStock + $baseQtyAdded, 3);

                $newRetail    = (isset($row['retail_price']) && $row['retail_price'] !== '' && (float) $row['retail_price'] > 0)
                    ? round((float) $row['retail_price'], 2)
                    : $oldRetail;
                $newWholesale = (isset($row['wholesale_price']) && $row['wholesale_price'] !== '' && (float) $row['wholesale_price'] > 0)
                    ? round((float) $row['wholesale_price'], 2)
                    : $oldWholesale;

                $product->update([
                    'purchase_price'  => $newAvgCost,
                    'retail_price'    => $newRetail,
                    'wholesale_price' => $newWholesale,
                ]);

                if ($newAvgCost != $oldCost || $newRetail != $oldRetail || $newWholesale != $oldWholesale) {
                    $priceHistoryLogs[] = [
                        'product_id'          => $product->id,
                        'old_purchase_price'  => $oldCost,
                        'new_purchase_price'  => $newAvgCost,
                        'old_retail_price'    => $oldRetail,
                        'new_retail_price'    => $newRetail,
                        'old_wholesale_price' => $oldWholesale,
                        'new_wholesale_price' => $newWholesale,
                        'user_id'             => Auth::id(),
                        'created_at'          => now(),
                    ];
                }

                $preparedItems[] = [
                    'product_id'        => $product->id,
                    'unit_used'         => $row['unit_used'],
                    'conversion_factor' => $factor,
                    'quantity'          => $billedQty,
                    'damaged_qty'       => $damagedQty,
                    'accepted_qty'      => $acceptedQty,
                    'base_qty_added'    => $baseQtyAdded,
                    'unit_cost'         => $unitCost,
                    'gst_rate'          => $gstRate,
                    'taxable_amount'    => $taxable,
                    'cgst_amount'       => $cgst,
                    'sgst_amount'       => $sgst,
                    'igst_amount'       => $igst,
                    'line_total'        => $lineTotal,
                ];
            }

            $rawTotal   = round($taxableTotal + $cgstTotal + $sgstTotal + $igstTotal, 2);
            $grandTotal = round($rawTotal, 0);
            $roundOff   = round($grandTotal - $rawTotal, 2);

            $paidAmount    = min($grandTotal, max(0.00, round((float) ($validated['paid_amount'] ?? 0), 2)));
            $balanceDue    = round($grandTotal - $paidAmount, 2);
            $paymentStatus = $balanceDue <= 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid');

            $purchase = Purchase::create([
                'fy_year'             => $fy,
                'supplier_id'         => $validated['supplier_id'] ?? null,
                'supplier_name'       => $validated['supplier_name'],
                'supplier_gstin'      => $supplierGstin,
                'supplier_state_code' => $supplierState,
                'supplier_invoice_no' => $validated['supplier_invoice_no'],
                'invoice_date'        => $validated['invoice_date'],
                'taxable_amount'      => round($taxableTotal, 2),
                'cgst_amount'         => round($cgstTotal, 2),
                'sgst_amount'         => round($sgstTotal, 2),
                'igst_amount'         => round($igstTotal, 2),
                'round_off'           => $roundOff,
                'grand_total'         => $grandTotal,
                'paid_amount'         => $paidAmount,
                'balance_due'         => $balanceDue,
                'payment_status'      => $paymentStatus,
                'notes'               => $validated['notes'] ?? null,
                'user_id'             => Auth::id(),
            ]);

            foreach ($priceHistoryLogs as $log) {
                $log['purchase_id'] = $purchase->id;
                ProductPriceHistory::create($log);
            }

            foreach ($preparedItems as $item) {
                $purchase->items()->create($item);
            }

            // Record stock movements in product_id ASC order to prevent deadlocks
            $sortedItems = collect($preparedItems)->sortBy('product_id')->values();
            foreach ($sortedItems as $item) {
                // Only accepted base stock enters the immutable stock ledger
                if ($item['base_qty_added'] > 0) {
                    $note = "Purchase Inv: {$purchase->supplier_invoice_no}";
                    if ($item['damaged_qty'] > 0) {
                        $note .= " ({$item['damaged_qty']} {$item['unit_used']} damaged excluded)";
                    }

                    $stock->record(
                        $item['product_id'],
                        'purchase',
                        $item['base_qty_added'],
                        Purchase::class,
                        $purchase->id,
                        $note
                    );
                }
            }

            return $purchase;
        });

        return redirect()->route('purchases.show', $purchase)
            ->with('success', "Purchase {$purchase->supplier_invoice_no} recorded and accepted stock updated.");
    }

    public function show(Purchase $purchase)
    {
        Gate::authorize('manage-purchases');

        $purchase->load('items.product', 'supplier', 'returns');
        return view('purchases.show', compact('purchase'));
    }
}