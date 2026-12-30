<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ShopSetting;
use App\Models\IndianState;
use App\Services\DocumentSequenceService;
use App\Services\EWayBillService;
use App\Services\GstEngineService;
use App\Services\StockLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public function create()
    {
        $settings = ShopSetting::firstOrFail();

        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'sku',
                'barcode',
                'hsn_code',
                'gst_rate',
                'base_unit',
                'secondary_unit',
                'conversion_factor',
                'retail_price',
                'wholesale_price',
                'is_tax_inclusive',
                'current_stock',
                'low_stock_alert_qty',
            ]);

        $customers = Customer::orderBy('name')
            ->get(['id', 'name', 'phone', 'gstin', 'state_code', 'customer_type']);

        $states = IndianState::orderBy('code')->get(['code', 'name']);

        return view('pos.create', compact('products', 'customers', 'settings', 'states'));
    }

    public function store(
        Request $request,
        DocumentSequenceService $seq,
        GstEngineService $gst,
        EWayBillService $eway,
        StockLedgerService $stock
    ): JsonResponse {
        $validated = $request->validate([
            'doc_type' => 'required|in:tax_invoice,estimate',
            'billing_mode' => 'required|in:retail,wholesale',
            'invoice_date' => 'nullable|date',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'nullable|string|max:255',
            'customer_gstin' => 'nullable|string|size:15',
            'place_of_supply_code' => 'nullable|string|size:2',
            'freight_loading_charges' => 'nullable|numeric|min:0',
            'apply_freight_gst' => 'nullable|boolean',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_mode' => 'nullable|in:Cash,UPI,NEFT/RTGS,Cheque',
            'payment_reference' => 'nullable|string|max:100',
            'vehicle_no' => 'nullable|string|max:20',
            'transporter_name' => 'nullable|string|max:100',
            'transporter_id' => 'nullable|string|max:15',
            'distance_km' => 'nullable|integer|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.unit_used' => 'required|string|max:20',
            'items.*.quantity' => 'required|numeric|min:0.001',
        ]);

        $settings = ShopSetting::firstOrFail();
        $invoiceDate = ! empty($validated['invoice_date']) ? now()->parse($validated['invoice_date']) : now();
        $customer = ! empty($validated['customer_id']) ? Customer::find($validated['customer_id']) : null;
        $customerGstin = ! empty($validated['customer_gstin'])
            ? strtoupper(trim($validated['customer_gstin']))
            : ($customer?->gstin ? strtoupper(trim($customer->gstin)) : null);
        $isB2b = $gst->isValidGstin($customerGstin);

        $fallbackPos = ! empty($validated['place_of_supply_code'])
            ? $validated['place_of_supply_code']
            : ($customer?->state_code ?: $settings->state_code);
        $posCode = $gst->extractStateCode($customerGstin, $fallbackPos);

        $freight = (float) ($validated['freight_loading_charges'] ?? 0);
        $applyFreightGst = (bool) ($validated['apply_freight_gst'] ?? true);

        $invoice = DB::transaction(function () use ($validated, $settings, $invoiceDate, $customer, $customerGstin, $isB2b, $posCode, $freight, $applyFreightGst, $seq, $gst, $eway, $stock) {
            $next = $seq->nextNumber($validated['doc_type'], $invoiceDate);

            // Pre-lock all unique product rows ordered by id ASC to prevent deadlocks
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

            // Authoritative server-side pricing & conversion factor lookup
            $lineItemsInput = [];
            foreach ($validated['items'] as $idx => $row) {
                $product = $lockedProducts->get((int) $row['product_id']);
                if (! $product) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.product_id" => 'Selected product was not found.',
                    ]);
                }

                $validUnits = array_filter([$product->base_unit, $product->secondary_unit]);
                if (! in_array($row['unit_used'], $validUnits, true)) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.unit_used" => "Invalid unit '{$row['unit_used']}' for {$product->name}.",
                    ]);
                }

                $isSecondary = $product->secondary_unit && $row['unit_used'] === $product->secondary_unit;
                $factor = $isSecondary ? (float) $product->conversion_factor : 1.000;

                $baseRate = $validated['billing_mode'] === 'wholesale'
                    ? (float) $product->wholesale_price
                    : (float) $product->retail_price;

                $unitPrice = round($baseRate * $factor, 2);
                $qty = (float) $row['quantity'];
                $baseQtyDeducted = round($qty * $factor, 3);

                // Wholesale is always Tax-Exclusive (+GST); Retail respects product flag
                $isTaxInclusive = $validated['billing_mode'] === 'wholesale'
                    ? false
                    : (bool) $product->is_tax_inclusive;

                $lineItemsInput[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'hsn_code' => $product->hsn_code,
                    'unit_used' => $row['unit_used'],
                    'conversion_factor' => $factor,
                    'quantity' => $qty,
                    'base_qty_deducted' => $baseQtyDeducted,
                    'unit_price' => $unitPrice,
                    'gst_rate' => (float) $product->gst_rate,
                    'is_tax_inclusive' => $isTaxInclusive,
                    'cost_price_snapshot' => (float) $product->purchase_price,
                ];
            }

            $calc = $gst->calculateInvoiceTotals(
                $lineItemsInput,
                $settings->state_code,
                $posCode,
                $freight,
                $applyFreightGst
            );

            $grandTotal = (float) $calc['grand_total'];
            $paidAmount = min($grandTotal, max(0.00, round((float) ($validated['paid_amount'] ?? 0), 2)));
            $balanceDue = max(0.00, round($grandTotal - $paidAmount, 2));

            // Walk-in customer credit guardrail: no unpaid balance allowed without a registered customer
            if ($validated['doc_type'] === 'tax_invoice' && empty($validated['customer_id']) && $balanceDue > 0.00) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Walk-in customers cannot have a pending credit balance. Pay in full or select a Customer.',
                ]);
            }

            $paymentStatus = $balanceDue <= 0.00 ? 'paid' : ($paidAmount > 0.00 ? 'partial' : 'unpaid');

            $requiresEway = $validated['doc_type'] === 'tax_invoice'
                && $eway->requiresEwayBill($grandTotal, $posCode, $settings);

            $invoice = Invoice::create([
                'fy_year' => $next['fy_year'],
                'doc_type' => $validated['doc_type'],
                'billing_mode' => $validated['billing_mode'],
                'invoice_no' => $next['document_no'],
                'invoice_date' => $invoiceDate->toDateString(),
                'customer_id' => $customer?->id,
                'customer_name' => ! empty($validated['customer_name']) ? $validated['customer_name'] : ($customer?->name ?? 'Walk-in Customer'),
                'customer_gstin' => $customerGstin,
                'place_of_supply_code' => $posCode,
                'is_b2b' => $isB2b,
                'taxable_total' => $calc['taxable_total'],
                'cgst_total' => $calc['cgst_total'],
                'sgst_total' => $calc['sgst_total'],
                'igst_total' => $calc['igst_total'],
                'freight_loading_charges' => $calc['freight_loading_charges'],
                'freight_gst_rate' => $calc['freight_gst_rate'],
                'freight_tax' => $calc['freight_tax'],
                'round_off' => $calc['round_off'],
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'balance_due' => $balanceDue,
                'payment_status' => $paymentStatus,
                'requires_eway_bill' => $requiresEway,
                'vehicle_no' => ! empty($validated['vehicle_no']) ? strtoupper(trim($validated['vehicle_no'])) : null,
                'transporter_name' => $validated['transporter_name'] ?? null,
                'transporter_id' => $validated['transporter_id'] ?? null,
                'distance_km' => $validated['distance_km'] ?? null,
                'user_id' => Auth::id(),
            ]);

            foreach ($calc['items'] as $item) {
                $invoice->items()->create([
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'hsn_code' => $item['hsn_code'],
                    'unit_used' => $item['unit_used'],
                    'conversion_factor' => $item['conversion_factor'],
                    'quantity' => $item['quantity'],
                    'base_qty_deducted' => $item['base_qty_deducted'],
                    'unit_price' => $item['unit_price'],
                    'gst_rate' => $item['gst_rate'],
                    'taxable_value' => $item['taxable_value'],
                    'cgst_amount' => $item['cgst_amount'],
                    'sgst_amount' => $item['sgst_amount'],
                    'igst_amount' => $item['igst_amount'],
                    'line_total' => $item['line_total'],
                    'cost_price_snapshot' => $item['cost_price_snapshot'],
                ]);
            }

            // Transactional immutable stock deduction in product_id ASC order to prevent deadlocks
            $sortedItems = collect($calc['items'])->sortBy('product_id')->values();
            foreach ($sortedItems as $item) {
                $stock->record(
                    $item['product_id'],
                    'sale',
                    -1 * $item['base_qty_deducted'],
                    Invoice::class,
                    $invoice->id,
                    "{$invoice->doc_type}: {$invoice->invoice_no}"
                );
            }

            if ($paidAmount > 0) {
                Payment::create([
                    'customer_id' => $invoice->customer_id,
                    'invoice_id' => $invoice->id,
                    'amount' => $paidAmount,
                    'payment_mode' => $validated['payment_mode'] ?? 'Cash',
                    'reference_no' => $validated['payment_reference'] ?? null,
                    'payment_date' => $invoiceDate->toDateString(),
                    'notes' => "Initial payment for {$invoice->invoice_no}",
                    'user_id' => Auth::id(),
                ]);
            }

            return $invoice;
        });

        $printUrl = route('print.show', [
            'invoice' => $invoice,
            'autoprint' => $settings->auto_print_on_save ? 1 : 0,
        ]);

        return response()->json([
            'status' => 'ok',
            'invoice_id' => $invoice->id,
            'invoice_no' => $invoice->invoice_no,
            'grand_total' => $invoice->grand_total,
            'requires_eway_bill' => $invoice->requires_eway_bill,
            'auto_print' => (bool) $settings->auto_print_on_save,
            'print_url' => $printUrl,
        ], 201);
    }
}