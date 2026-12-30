<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ShopSetting;
use App\Services\DocumentSequenceService;
use App\Services\EWayBillService;
use App\Services\GstEngineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'tax_invoice');

        $invoices = Invoice::with('customer:id,name')
            ->where('doc_type', in_array($tab, ['tax_invoice', 'estimate'], true) ? $tab : 'tax_invoice')
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('invoices.index', compact('invoices', 'tab'));
    }

    /**
     * One-click conversion: Estimate / Delivery Challan -> GST Tax Invoice.
     * Does NOT deduct stock again since stock was deducted when the estimate was issued.
     */
    public function convertEstimate(
        Invoice $estimate,
        DocumentSequenceService $seq,
        GstEngineService $gst,
        EWayBillService $eway
    ) {
        $settings = ShopSetting::firstOrFail();

        $taxInvoice = DB::transaction(function () use ($estimate, $seq, $gst, $eway, $settings) {
            $lockedEstimate = Invoice::where('id', $estimate->id)->lockForUpdate()->firstOrFail();
            abort_if(
                $lockedEstimate->doc_type !== 'estimate' || $lockedEstimate->is_converted,
                422,
                'Document cannot be converted.'
            );

            $lockedEstimate->load('items.product');
            $next = $seq->nextNumber('tax_invoice', now());
            $fallbackPos = $lockedEstimate->place_of_supply_code ?: $settings->state_code;
            $posCode = $gst->extractStateCode($lockedEstimate->customer_gstin, $fallbackPos);
            $applyFreightGst = (float) $lockedEstimate->freight_loading_charges > 0
                ? (float) $lockedEstimate->freight_gst_rate > 0
                : true;

            $calc = $gst->calculateInvoiceTotals(
                $lockedEstimate->items->map(fn ($i) => [
                    'product_id' => $i->product_id,
                    'product_name' => $i->product_name,
                    'hsn_code' => $i->hsn_code,
                    'unit_used' => $i->unit_used,
                    'conversion_factor' => $i->conversion_factor,
                    'quantity' => $i->quantity,
                    'base_qty_deducted' => $i->base_qty_deducted,
                    'unit_price' => $i->unit_price,
                    'gst_rate' => $i->gst_rate,
                    'is_tax_inclusive' => $lockedEstimate->billing_mode === 'wholesale'
                        ? false
                        : (bool) ($i->product?->is_tax_inclusive ?? true),
                    'cost_price_snapshot' => $i->cost_price_snapshot,
                ])->toArray(),
                $settings->state_code,
                $posCode,
                (float) $lockedEstimate->freight_loading_charges,
                $applyFreightGst
            );

            $paid = (float) $lockedEstimate->paid_amount;
            $balance = max(0.00, round($calc['grand_total'] - $paid, 2));
            $status = $balance <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');

            $taxInvoice = Invoice::create([
                'fy_year' => $next['fy_year'],
                'doc_type' => 'tax_invoice',
                'billing_mode' => $lockedEstimate->billing_mode,
                'invoice_no' => $next['document_no'],
                'invoice_date' => now()->toDateString(),
                'customer_id' => $lockedEstimate->customer_id,
                'customer_name' => $lockedEstimate->customer_name,
                'customer_gstin' => $lockedEstimate->customer_gstin,
                'place_of_supply_code' => $posCode,
                'is_b2b' => $gst->isValidGstin($lockedEstimate->customer_gstin),
                'taxable_total' => $calc['taxable_total'],
                'cgst_total' => $calc['cgst_total'],
                'sgst_total' => $calc['sgst_total'],
                'igst_total' => $calc['igst_total'],
                'freight_loading_charges' => $calc['freight_loading_charges'],
                'freight_gst_rate' => $calc['freight_gst_rate'],
                'freight_tax' => $calc['freight_tax'],
                'round_off' => $calc['round_off'],
                'grand_total' => $calc['grand_total'],
                'paid_amount' => $paid,
                'balance_due' => $balance,
                'payment_status' => $status,
                'requires_eway_bill' => $eway->requiresEwayBill($calc['grand_total'], $posCode, $settings),
                'vehicle_no' => $lockedEstimate->vehicle_no,
                'transporter_name' => $lockedEstimate->transporter_name,
                'transporter_id' => $lockedEstimate->transporter_id,
                'distance_km' => $lockedEstimate->distance_km,
                'converted_from_estimate_id' => $lockedEstimate->id,
                'user_id' => Auth::id(),
            ]);

            foreach ($calc['items'] as $item) {
                $taxInvoice->items()->create([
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

            $lockedEstimate->update(['is_converted' => true]);

            return $taxInvoice;
        });

        return redirect()->route('print.show', ['invoice' => $taxInvoice, 'autoprint' => 1])
            ->with('success', "Converted to GST Tax Invoice {$taxInvoice->invoice_no}.");
    }

    public function downloadEwayJson(Invoice $invoice, EWayBillService $eway)
    {
        $invoice->load('items');
        $settings = ShopSetting::firstOrFail();
        $payload = $eway->buildNicJson($invoice, $settings);
        $filename = 'EWAY_' . str_replace('/', '_', $invoice->invoice_no) . '.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    public function saveEwayDetails(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'eway_bill_no' => 'required|digits:12',
            'eway_valid_until' => 'required|date',
            'vehicle_no' => 'nullable|string|max:20',
        ]);

        $invoice->update($validated);

        return back()->with('success', "E-Way Bill {$validated['eway_bill_no']} saved.");
    }

    public function updateEwayBill(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'eway_bill_no'     => 'required|digits:12',
            'eway_valid_until' => 'nullable|date',
        ]);

        $invoice->update([
            'eway_bill_no'     => trim($validated['eway_bill_no']),
            'eway_valid_until' => $validated['eway_valid_until'] ?? null,
        ]);

        return back()->with('success', "E-Way Bill updated for {$invoice->invoice_no}.");
    }
}