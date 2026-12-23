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
            ->limit(10)
            ->get(['id', 'invoice_no', 'invoice_date', 'customer_name', 'grand_total', 'place_of_supply_code']);

        return view('dashboard.index', compact('kpis', 'lowStockProducts', 'pendingEwayInvoices'));
    }
}