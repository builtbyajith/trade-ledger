<?php

namespace App\Services;

use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Support\Collection;

class ReportService
{
    public function getDashboardKpis(bool $includeProfit = false): array
    {
        $today = now()->toDateString();

        $retailSales = (float) Invoice::whereDate('invoice_date', $today)
            ->where('doc_type', 'tax_invoice')
            ->where('billing_mode', 'retail')
            ->sum('grand_total');

        $wholesaleSales = (float) Invoice::whereDate('invoice_date', $today)
            ->where('doc_type', 'tax_invoice')
            ->where('billing_mode', 'wholesale')
            ->sum('grand_total');

        $pendingCredit = (float) Invoice::where('balance_due', '>', 0)
            ->where(function ($q) {
                $q->where('doc_type', 'tax_invoice')
                  ->orWhere('is_converted', false);
            })
            ->sum('balance_due');

        $pendingEwayCount = Invoice::where('doc_type', 'tax_invoice')
            ->where('requires_eway_bill', true)
            ->whereNull('eway_bill_no')
            ->count();

        $lowStockCount = Product::where('is_active', true)
            ->whereColumn('current_stock', '<=', 'low_stock_alert_qty')
            ->count();

        $kpis = [
            'today_retail_sales' => round($retailSales, 2),
            'today_wholesale_sales' => round($wholesaleSales, 2),
            'pending_market_credit' => round($pendingCredit, 2),
            'pending_eway_bills' => $pendingEwayCount,
            'low_stock_alerts' => $lowStockCount,
        ];

        if ($includeProfit) {
            $todayItems = InvoiceItem::whereHas('invoice', function ($q) use ($today) {
                $q->whereDate('invoice_date', $today)
                  ->where('doc_type', 'tax_invoice');
            })->get(['taxable_value', 'base_qty_deducted', 'cost_price_snapshot']);

            $revenue = $todayItems->sum('taxable_value');
            $cogs = $todayItems->sum(fn ($i) => (float) $i->base_qty_deducted * (float) $i->cost_price_snapshot);

            $kpis['today_gross_profit'] = round((float) $revenue - (float) $cogs, 2);
        }

        return $kpis;
    }

    /**
     * GSTR-1 Sales & Credit Notes dataset for CA export (grouped by Buyer GSTIN & document).
     */
    public function getGstr1Rows(string $fromDate, string $toDate): Collection
    {
        $rows = collect();

        $invoices = Invoice::where('doc_type', 'tax_invoice')
            ->whereBetween('invoice_date', [$fromDate, $toDate])
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();

        foreach ($invoices as $inv) {
            $rows->push([
                'doc_type' => $inv->is_b2b ? 'B2B' : 'B2C',
                'buyer_gstin' => $inv->customer_gstin ?: 'URP',
                'buyer_name' => $inv->customer_name,
                'place_of_supply' => $inv->place_of_supply_code,
                'doc_no' => $inv->invoice_no,
                'doc_date' => $inv->invoice_date->format('d-m-Y'),
                'taxable_value' => (float) $inv->taxable_total,
                'cgst' => (float) $inv->cgst_total,
                'sgst' => (float) $inv->sgst_total,
                'igst' => (float) $inv->igst_total,
                'invoice_value' => (float) $inv->grand_total,
            ]);
        }

        $creditNotes = CreditNote::with('originalInvoice:id,customer_gstin,place_of_supply_code,is_b2b', 'customer:id,name')
            ->whereBetween('return_date', [$fromDate, $toDate])
            ->orderBy('return_date')
            ->orderBy('id')
            ->get();

        foreach ($creditNotes as $cn) {
            $orig = $cn->originalInvoice;
            $rows->push([
                'doc_type' => 'CREDIT_NOTE',
                'buyer_gstin' => $orig?->customer_gstin ?: 'URP',
                'buyer_name' => $cn->customer?->name ?? 'Walk-in Customer',
                'place_of_supply' => $orig?->place_of_supply_code ?? '33',
                'doc_no' => $cn->credit_note_no,
                'doc_date' => $cn->return_date->format('d-m-Y'),
                'taxable_value' => -1 * (float) $cn->taxable_total,
                'cgst' => -1 * (float) $cn->cgst_total,
                'sgst' => -1 * (float) $cn->sgst_total,
                'igst' => -1 * (float) $cn->igst_total,
                'invoice_value' => -1 * (float) $cn->grand_total,
            ]);
        }

        return $rows;
    }

    /**
     * GSTR-2B Purchase ITC Register dataset.
     */
    public function getGstr2bRows(string $fromDate, string $toDate): Collection
    {
        return Purchase::whereBetween('invoice_date', [$fromDate, $toDate])
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get()
            ->map(fn (Purchase $p) => [
                'supplier_gstin' => $p->supplier_gstin ?: 'URP',
                'supplier_name' => $p->supplier_name,
                'state_code' => $p->supplier_state_code,
                'invoice_no' => $p->supplier_invoice_no,
                'invoice_date' => $p->invoice_date->format('d-m-Y'),
                'taxable_value' => (float) $p->taxable_amount,
                'cgst_itc' => (float) $p->cgst_amount,
                'sgst_itc' => (float) $p->sgst_amount,
                'igst_itc' => (float) $p->igst_amount,
                'total_itc' => round((float) $p->cgst_amount + (float) $p->sgst_amount + (float) $p->igst_amount, 2),
                'grand_total' => (float) $p->grand_total,
            ]);
    }
}