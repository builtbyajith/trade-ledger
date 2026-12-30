<?php

namespace App\Services;

use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    public function getDashboardKpis(bool $includeProfit = false): array
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $retailSales = (float) Invoice::whereDate('invoice_date', $today)
            ->where('doc_type', 'tax_invoice')
            ->where('billing_mode', 'retail')
            ->sum('grand_total');

        $wholesaleSales = (float) Invoice::whereDate('invoice_date', $today)
            ->where('doc_type', 'tax_invoice')
            ->where('billing_mode', 'wholesale')
            ->sum('grand_total');

        $monthlyGrossSales = (float) Invoice::where('doc_type', 'tax_invoice')
            ->whereBetween('invoice_date', [$monthStart, $monthEnd])
            ->sum('grand_total');

        $monthlyCreditNotes = (float) CreditNote::whereBetween('return_date', [$monthStart, $monthEnd])
            ->sum('grand_total');

        $pendingCreditQuery = Invoice::where('doc_type', 'tax_invoice')
            ->where('balance_due', '>', 0);

        $pendingCredit = (float) (clone $pendingCreditQuery)->sum('balance_due');
        $debtorCount = (int) (clone $pendingCreditQuery)
            ->whereNotNull('customer_id')
            ->distinct('customer_id')
            ->count('customer_id');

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
            'today_total_sales' => round($retailSales + $wholesaleSales, 2),
            'monthly_revenue' => round($monthlyGrossSales - $monthlyCreditNotes, 2),
            'monthly_credit_notes' => round($monthlyCreditNotes, 2),
            'pending_market_credit' => round($pendingCredit, 2),
            'debtor_count' => $debtorCount,
            'pending_eway_bills' => $pendingEwayCount,
            'low_stock_alerts' => $lowStockCount,
        ];

        if ($includeProfit) {
            $todayItems = InvoiceItem::whereHas('invoice', function ($q) use ($today) {
                $q->whereDate('invoice_date', $today)
                    ->where('doc_type', 'tax_invoice');
            })->get(['taxable_value', 'base_qty_deducted', 'cost_price_snapshot']);

            $revenue = (float) $todayItems->sum('taxable_value');
            $cogs = (float) $todayItems->sum(fn ($i) => (float) $i->base_qty_deducted * (float) $i->cost_price_snapshot);

            $todayCnItems = CreditNoteItem::with(['invoiceItem:id,cost_price_snapshot', 'product:id,purchase_price'])
                ->whereHas('creditNote', fn ($q) => $q->whereDate('return_date', $today))
                ->get(['invoice_item_id', 'product_id', 'taxable_value', 'base_qty_restored']);

            $cnRevenue = (float) $todayCnItems->sum('taxable_value');
            $cnCogs = (float) $todayCnItems->sum(function ($ci) {
                $cost = (float) ($ci->invoiceItem?->cost_price_snapshot ?? $ci->product?->purchase_price ?? 0);

                return (float) $ci->base_qty_restored * $cost;
            });

            // Pending Vendor Payables (consistent with SupplierController::index)
            $totalOpening = (float) Supplier::sum('opening_balance');
            $totalBilled = (float) Purchase::whereNotNull('supplier_id')->sum('grand_total');
            $totalPaid = (float) SupplierPayment::sum('amount');
            $totalReturns = (float) PurchaseReturn::whereHas('purchase', fn ($q) => $q->whereNotNull('supplier_id'))->sum('grand_total');
            $pendingPayables = round(max(0.00, $totalOpening + $totalBilled - $totalPaid - $totalReturns), 2);

            // Net Monthly GST Liability (GSTR-1 Output Tax minus GSTR-2B Net ITC)
            $gstr1 = $this->getGstr1Rows($monthStart, $monthEnd);
            $gstr2b = $this->getGstr2bRows($monthStart, $monthEnd);
            $outputGst = round((float) $gstr1->sum('cgst') + (float) $gstr1->sum('sgst') + (float) $gstr1->sum('igst'), 2);
            $inputItc = round((float) $gstr2b->sum('cgst_itc') + (float) $gstr2b->sum('sgst_itc') + (float) $gstr2b->sum('igst_itc'), 2);

            $kpis['today_gross_profit'] = round(($revenue - $cogs) - ($cnRevenue - $cnCogs), 2);
            $kpis['pending_vendor_payables'] = $pendingPayables;
            $kpis['monthly_output_gst'] = $outputGst;
            $kpis['monthly_input_itc'] = $inputItc;
            $kpis['net_monthly_gst_liability'] = round($outputGst - $inputItc, 2);
        }

        return $kpis;
    }

    /**
     * Daily Retail vs Wholesale sales trend for the last N days (inclusive of today).
     */
    public function getDailySalesTrend(int $days = 14): array
    {
        $days = max(1, min(90, $days));
        $startDate = now()->subDays($days - 1)->startOfDay();
        $endDate = now()->endOfDay();

        $invoices = Invoice::where('doc_type', 'tax_invoice')
            ->whereBetween('invoice_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get(['invoice_date', 'billing_mode', 'grand_total']);

        $buckets = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $key = $d->toDateString();
            $buckets[$key] = [
                'label' => $d->format('d M'),
                'retail' => 0.0,
                'wholesale' => 0.0,
            ];
        }

        foreach ($invoices as $inv) {
            $key = Carbon::parse($inv->invoice_date)->toDateString();
            if (! isset($buckets[$key])) {
                continue;
            }
            if ($inv->billing_mode === 'wholesale') {
                $buckets[$key]['wholesale'] += (float) $inv->grand_total;
            } else {
                $buckets[$key]['retail'] += (float) $inv->grand_total;
            }
        }

        return [
            'labels' => array_column($buckets, 'label'),
            'retail' => array_map(fn ($b) => round($b['retail'], 2), array_values($buckets)),
            'wholesale' => array_map(fn ($b) => round($b['wholesale'], 2), array_values($buckets)),
        ];
    }

    /**
     * Revenue breakdown by dynamic product category (current month, falling back to all-time).
     */
    public function getCategorySalesBreakdown(): array
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $query = fn (bool $thisMonth) => InvoiceItem::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->join('products', 'products.id', '=', 'invoice_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->where('invoices.doc_type', 'tax_invoice')
            ->when($thisMonth, fn ($q) => $q->whereBetween('invoices.invoice_date', [$monthStart, $monthEnd]))
            ->selectRaw('categories.name as category_name, SUM(invoice_items.line_total) as total_revenue')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total_revenue')
            ->get();

        $rows = $query(true);
        $scope = 'This Month';

        if ($rows->isEmpty()) {
            $rows = $query(false);
            $scope = 'All Time';
        }

        return [
            'scope' => $scope,
            'labels' => $rows->pluck('category_name')->values()->all(),
            'values' => $rows->map(fn ($r) => round((float) $r->total_revenue, 2))->values()->all(),
        ];
    }

    /**
     * Monthly Invoiced vs Collected cash flow comparison over the last N months.
     */
    public function getMonthlyCollectionComparison(int $months = 6): array
    {
        $months = max(1, min(24, $months));
        $startDate = now()->subMonths($months - 1)->startOfMonth()->toDateString();
        $endDate = now()->endOfMonth()->toDateString();

        $buckets = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $m = now()->subMonths($i)->startOfMonth();
            $key = $m->format('Y-m');
            $buckets[$key] = [
                'label' => $m->format('M y'),
                'invoiced' => 0.0,
                'collected' => 0.0,
            ];
        }

        $invoices = Invoice::where('doc_type', 'tax_invoice')
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->get(['invoice_date', 'grand_total']);

        foreach ($invoices as $inv) {
            $key = Carbon::parse($inv->invoice_date)->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['invoiced'] += (float) $inv->grand_total;
            }
        }

        $payments = Payment::whereBetween('payment_date', [$startDate, $endDate])
            ->get(['payment_date', 'amount']);

        foreach ($payments as $pay) {
            $key = Carbon::parse($pay->payment_date)->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['collected'] += (float) $pay->amount;
            }
        }

        return [
            'labels' => array_column($buckets, 'label'),
            'invoiced' => array_map(fn ($b) => round($b['invoiced'], 2), array_values($buckets)),
            'collected' => array_map(fn ($b) => round($b['collected'], 2), array_values($buckets)),
        ];
    }

    /**
     * Top pending Khata debtors ordered by highest unpaid balance.
     */
    public function getTopKhataDebtors(int $limit = 5): Collection
    {
        return Customer::query()
            ->withSum(
                ['invoices as total_due' => fn ($q) => $q->where('doc_type', 'tax_invoice')->where('balance_due', '>', 0)],
                'balance_due'
            )
            ->get(['id', 'name', 'phone', 'customer_type'])
            ->filter(fn ($c) => (float) ($c->total_due ?? 0) > 0)
            ->sortByDesc(fn ($c) => (float) $c->total_due)
            ->take($limit)
            ->values();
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
                'taxable_value' => (float) $inv->taxable_total + ((float) $inv->freight_gst_rate > 0 ? (float) $inv->freight_loading_charges : 0.0),
                'cgst' => (float) $inv->cgst_total,
                'sgst' => (float) $inv->sgst_total,
                'igst' => (float) $inv->igst_total,
                'invoice_value' => (float) $inv->grand_total,
            ]);
        }

        $creditNotes = CreditNote::with('originalInvoice:id,invoice_no,invoice_date,customer_gstin,place_of_supply_code,is_b2b', 'customer:id,name')
            ->whereBetween('return_date', [$fromDate, $toDate])
            ->orderBy('return_date')
            ->orderBy('id')
            ->get();

        foreach ($creditNotes as $cn) {
            $orig = $cn->originalInvoice;
            $isB2b = (bool) ($orig?->is_b2b ?? false);
            $rows->push([
                'doc_type' => $isB2b ? 'CDNR' : 'CDNUR',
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
     * GSTR-2B Purchase ITC Register dataset (Purchases minus Vendor Damage Returns / Debit Notes).
     */
    public function getGstr2bRows(string $fromDate, string $toDate): Collection
    {
        $rows = collect();

        $purchases = Purchase::whereBetween('invoice_date', [$fromDate, $toDate])
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();

        foreach ($purchases as $p) {
            $rows->push([
                'doc_type' => 'PURCHASE',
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

        $returns = PurchaseReturn::with('purchase:id,supplier_state_code')
            ->whereBetween('return_date', [$fromDate, $toDate])
            ->orderBy('return_date')
            ->orderBy('id')
            ->get();

        foreach ($returns as $ret) {
            $totalTax = round((float) $ret->cgst_total + (float) $ret->sgst_total + (float) $ret->igst_total, 2);
            $rows->push([
                'doc_type' => 'DEBIT_NOTE',
                'supplier_gstin' => $ret->supplier_gstin ?: 'URP',
                'supplier_name' => $ret->supplier_name,
                'state_code' => $ret->purchase?->supplier_state_code ?? '33',
                'invoice_no' => $ret->debit_note_no,
                'invoice_date' => $ret->return_date->format('d-m-Y'),
                'taxable_value' => -1 * (float) $ret->taxable_total,
                'cgst_itc' => -1 * (float) $ret->cgst_total,
                'sgst_itc' => -1 * (float) $ret->sgst_total,
                'igst_itc' => -1 * (float) $ret->igst_total,
                'total_itc' => -1 * $totalTax,
                'grand_total' => -1 * (float) $ret->grand_total,
            ]);
        }

        return $rows;
    }
}
