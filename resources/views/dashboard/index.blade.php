@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="p-6 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
            <p class="text-sm text-slate-500">Overview for {{ now()->format('d M Y') }}</p>
        </div>
        <a href="{{ route('pos.create') }}"
           class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
            + New GST Bill / Estimate
        </a>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
        <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
            <div class="text-xs font-medium text-slate-500 uppercase">Today Retail Sales</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">₹{{ number_format($kpis['today_retail_sales'], 2) }}</div>
        </div>

        <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
            <div class="text-xs font-medium text-slate-500 uppercase">Today Wholesale Sales</div>
            <div class="mt-2 text-2xl font-bold text-indigo-700">₹{{ number_format($kpis['today_wholesale_sales'], 2) }}</div>
        </div>

        <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
            <div class="text-xs font-medium text-slate-500 uppercase">Pending Market Credit</div>
            <div class="mt-2 text-2xl font-bold text-amber-600">₹{{ number_format($kpis['pending_market_credit'], 2) }}</div>
        </div>

        <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
            <div class="text-xs font-medium text-slate-500 uppercase">Pending E-Way Bills</div>
            <div class="mt-2 text-2xl font-bold text-rose-600">{{ $kpis['pending_eway_bills'] }}</div>
        </div>

        <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
            <div class="text-xs font-medium text-slate-500 uppercase">Low Stock Alerts</div>
            <div class="mt-2 text-2xl font-bold text-orange-600">{{ $kpis['low_stock_alerts'] }}</div>
        </div>

        @can('view-cost-and-profit')
            <div class="bg-emerald-50 rounded-xl p-4 shadow-sm border border-emerald-200">
                <div class="text-xs font-medium text-emerald-700 uppercase">Today Gross Profit (Owner)</div>
                <div class="mt-2 text-2xl font-bold text-emerald-800">₹{{ number_format($kpis['today_gross_profit'] ?? 0, 2) }}</div>
            </div>
        @endcan
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Pending E-Way Bills -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
                <h2 class="font-semibold text-slate-800">Pending E-Way Bills</h2>
                <a href="{{ route('invoices.index') }}" class="text-xs text-blue-600 hover:underline">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-2">Invoice</th>
                            <th class="px-4 py-2">Customer</th>
                            <th class="px-4 py-2 text-right">Amount</th>
                            <th class="px-4 py-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($pendingEwayInvoices as $inv)
                            <tr>
                                <td class="px-4 py-2 font-mono text-xs">{{ $inv->invoice_no }}</td>
                                <td class="px-4 py-2">{{ $inv->customer_name }}</td>
                                <td class="px-4 py-2 text-right font-mono">₹{{ number_format($inv->grand_total, 2) }}</td>
                                <td class="px-4 py-2 text-right">
                                    <a href="{{ route('invoices.eway.json', $inv) }}"
                                       class="text-xs text-indigo-600 hover:underline">JSON</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-400">No pending E-Way Bills.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Low Stock Alerts -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
                <h2 class="font-semibold text-slate-800">Low Stock Alerts</h2>
                <a href="{{ route('products.index', ['low_stock' => 1]) }}" class="text-xs text-blue-600 hover:underline">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-2">Product</th>
                            <th class="px-4 py-2">Category</th>
                            <th class="px-4 py-2 text-right">Stock</th>
                            <th class="px-4 py-2 text-right">Alert At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($lowStockProducts as $product)
                            <tr>
                                <td class="px-4 py-2 font-medium">{{ $product->name }}</td>
                                <td class="px-4 py-2 text-slate-500">{{ $product->category?->name }}</td>
                                <td class="px-4 py-2 text-right font-mono text-rose-600">
                                    {{ number_format($product->current_stock, 3) }} {{ $product->base_unit }}
                                </td>
                                <td class="px-4 py-2 text-right font-mono text-slate-500">
                                    {{ number_format($product->low_stock_alert_qty, 3) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-400">All products are well stocked.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection