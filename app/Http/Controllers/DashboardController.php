<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Product;
use App\Services\ReportService;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function index(ReportService $reports)
    {
        $isOwner = Gate::allows('view-cost-and-profit');
        $kpis = $reports->getDashboardKpis($isOwner);

        $salesTrend = $reports->getDailySalesTrend(14);
        $categoryBreakdown = $reports->getCategorySalesBreakdown();
        $cashFlowTrend = $reports->getMonthlyCollectionComparison(6);

        $topDebtors = $reports->getTopKhataDebtors(5);

        $lowStockProducts = Product::with('category:id,name')
            ->where('is_active', true)
            ->whereColumn('current_stock', '<=', 'low_stock_alert_qty')
            ->orderBy('current_stock')
            ->limit(10)
            ->get();

        $pendingEwayInvoices = Invoice::where('doc_type', 'tax_invoice')
            ->where('requires_eway_bill', true)
            ->whereNull('eway_bill_no')
            ->latest('invoice_date')
            ->latest('id')
            ->limit(5)
            ->get(['id', 'invoice_no', 'invoice_date', 'customer_name', 'grand_total', 'place_of_supply_code']);

        $recentInvoices = Invoice::where('doc_type', 'tax_invoice')
            ->latest('invoice_date')
            ->latest('id')
            ->limit(5)
            ->get(['id', 'invoice_no', 'invoice_date', 'customer_name', 'billing_mode', 'grand_total', 'payment_status', 'requires_eway_bill', 'eway_bill_no']);

        return view('dashboard.index', compact(
            'kpis',
            'salesTrend',
            'categoryBreakdown',
            'cashFlowTrend',
            'topDebtors',
            'lowStockProducts',
            'pendingEwayInvoices',
            'recentInvoices'
        ));
    }
}
