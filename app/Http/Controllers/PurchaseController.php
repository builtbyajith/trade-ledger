<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\ShopSetting;
use App\Services\DocumentSequenceService;
use App\Services\GstEngineService;
use App\Services\StockLedgerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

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

        return view('purchases.create', compact('products', 'settings'));
    }

    public function store(
        Request $request,
        GstEngineService $gst,
        DocumentSequenceService $seq,
        StockLedgerService $stock
    ) {
        Gate::authorize('manage-purchases');

        $validated = $request->validate([
            'supplier_name' => 'required|string|max:255',
            'supplier_gstin' => 'nullable|string|size:15',
            'supplier_invoice_no' => 'required|string|max:50',
            'invoice_date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.unit_used' => 'required|string|max:20',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'items.*.gst_rate' => 'required|numeric|in:0,5,12,18,28',
        ]);

        $settings = ShopSetting::firstOrFail();
        $supplierState = $gst->extractStateCode($validated['supplier_gstin'] ?? null, $settings->state_code);
        $isIntraState = ($supplierState === $settings->state_code);
        $fy = $seq->getCurrentFy(Carbon::parse($validated['invoice_date']));

        $purchase = DB::transaction(function () use ($validated, $supplierState, $isIntraState, $fy, $stock) {
            $taxableTotal = 0.0;
            $cgstTotal = 0.0;
            $sgstTotal = 0.0;
            $igstTotal = 0.0;
            $preparedItems = [];

            foreach ($validated['items'] as $row) {
                $product = Product::findOrFail($row['product_id']);
                $factor = ($product->secondary_unit && $row['unit_used'] === $product->secondary_unit)
                    ? (float) $product->conversion_factor
                    : 1.000;

                $qty = (float) $row['quantity'];
                $baseQtyAdded = round($qty * $factor, 3);
                $unitCost = (float) $row['unit_cost'];
                $gstRate = (float) $row['gst_rate'];

                $taxable = round($qty * $unitCost, 2);
                $tax = round($taxable * ($gstRate / 100), 2);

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
                $cgstTotal += $cgst;
                $sgstTotal += $sgst;
                $igstTotal += $igst;

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'unit_used' => $row['unit_used'],
                    'conversion_factor' => $factor,
                    'quantity' => $qty,
                    'base_qty_added' => $baseQtyAdded,
                    'unit_cost' => $unitCost,
                    'gst_rate' => $gstRate,
                    'taxable_amount' => $taxable,
                    'cgst_amount' => $cgst,
                    'sgst_amount' => $sgst,
                    'igst_amount' => $igst,
                    'line_total' => $lineTotal,
                ];
            }

            $rawTotal = round($taxableTotal + $cgstTotal + $sgstTotal + $igstTotal, 2);
            $grandTotal = round($rawTotal, 0);
            $roundOff = round($grandTotal - $rawTotal, 2);

            $purchase = Purchase::create([
                'fy_year' => $fy,
                'supplier_name' => $validated['supplier_name'],
                'supplier_gstin' => ! empty($validated['supplier_gstin']) ? strtoupper($validated['supplier_gstin']) : null,
                'supplier_state_code' => $supplierState,
                'supplier_invoice_no' => $validated['supplier_invoice_no'],
                'invoice_date' => $validated['invoice_date'],
                'taxable_amount' => round($taxableTotal, 2),
                'cgst_amount' => round($cgstTotal, 2),
                'sgst_amount' => round($sgstTotal, 2),
                'igst_amount' => round($igstTotal, 2),
                'round_off' => $roundOff,
                'grand_total' => $grandTotal,
                'notes' => $validated['notes'] ?? null,
                'user_id' => Auth::id(),
            ]);

            foreach ($preparedItems as $item) {
                $purchase->items()->create($item);

                // Update immutable stock ledger (stock IN)
                $stock->record(
                    $item['product_id'],
                    'purchase',
                    $item['base_qty_added'],
                    Purchase::class,
                    $purchase->id,
                    "Purchase Inv: {$purchase->supplier_invoice_no}"
                );
            }

            return $purchase;
        });

        return redirect()->route('purchases.show', $purchase)
            ->with('success', "Purchase {$purchase->supplier_invoice_no} recorded and stock updated.");
    }

    public function show(Purchase $purchase)
    {
        Gate::authorize('manage-purchases');

        $purchase->load('items.product');
        return view('purchases.show', compact('purchase'));
    }
}