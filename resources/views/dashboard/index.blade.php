@extends('layouts.app')

@section('title', 'Executive Dashboard')

@section('content')
<div x-data="dashboardCockpit(@js($salesTrend), @js($categoryBreakdown), @js($cashFlowTrend))"
     x-init="initCharts()"
     class="p-5 lg:p-6 space-y-6">

    <!-- Executive Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Executive Dashboard</h1>
                <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">
                    Live ERP Cockpit
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">
                Business snapshot for {{ now()->format('l, d M Y') }} · Offline GST &amp; Inventory Analytics
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('manage-reports')
                <a href="{{ route('reports.index') }}"
                   class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs sm:text-sm font-medium hover:bg-slate-50 transition">
                    GST Reports
                </a>
            @endcan
            @can('manage-purchases')
                <a href="{{ route('purchases.create') }}"
                   class="px-3.5 py-2 rounded-lg bg-slate-900 text-white text-xs sm:text-sm font-semibold hover:bg-slate-800 transition">
                    + Stock-In Purchase
                </a>
            @endcan
            <a href="{{ route('pos.create') }}"
               class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs sm:text-sm font-semibold shadow-sm hover:bg-emerald-700 transition">
                + New GST Bill / POS
            </a>
        </div>
    </div>

    <!-- Top KPI Summary Strip (Balanced 3x2 Grid) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <!-- 1. Today's Total Sales -->
        <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Today's Sales</span>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">Live</span>
            </div>
            <div class="text-xl xl:text-2xl font-bold font-mono tabular-nums tracking-tight text-slate-900">
                ₹{{ number_format($kpis['today_total_sales'], 2) }}
            </div>
            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500 font-mono">
                <span>Ret: ₹{{ number_format($kpis['today_retail_sales'], 0) }}</span>
                <span class="text-slate-300">·</span>
                <span>WS: ₹{{ number_format($kpis['today_wholesale_sales'], 0) }}</span>
            </div>
        </div>

        <!-- 2. Monthly Revenue -->
        <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Monthly Revenue</span>
                <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold">{{ now()->format('M Y') }}</span>
            </div>
            <div class="text-xl xl:text-2xl font-bold font-mono tabular-nums tracking-tight text-indigo-700">
                ₹{{ number_format($kpis['monthly_revenue'], 2) }}
            </div>
            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500 font-mono">
                <span>Net of CN: ₹{{ number_format($kpis['monthly_credit_notes'], 2) }}</span>
            </div>
        </div>

        <!-- 3. Pending Market Credit / Khata Receivable -->
        <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Khata Receivable</span>
                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[10px] font-bold">
                    {{ $kpis['debtor_count'] }} {{ Str::plural('Party', $kpis['debtor_count']) }}
                </span>
            </div>
            <div class="text-xl xl:text-2xl font-bold font-mono tabular-nums tracking-tight text-amber-600">
                ₹{{ number_format($kpis['pending_market_credit'], 2) }}
            </div>
            <div class="text-xs text-slate-500">
                <a href="{{ route('customers.index') }}" class="text-indigo-600 hover:underline font-medium">View customer ledger &rarr;</a>
            </div>
        </div>

        @can('is-owner')
            <!-- 4. Pending Vendor Payables -->
            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Vendor Payables</span>
                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[10px] font-bold">Owner</span>
                </div>
                <div class="text-xl xl:text-2xl font-bold font-mono tabular-nums tracking-tight text-rose-600">
                    ₹{{ number_format($kpis['pending_vendor_payables'] ?? 0, 2) }}
                </div>
                <div class="text-xs text-slate-500">
                    <a href="{{ route('suppliers.index') }}" class="text-indigo-600 hover:underline font-medium">Pay suppliers &rarr;</a>
                </div>
            </div>

            <!-- 5. Net Monthly GST Liability -->
            @php
                $netGst = (float) ($kpis['net_monthly_gst_liability'] ?? 0);
            @endphp
            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Net GST Liability</span>
                    <span class="px-2 py-0.5 rounded-full {{ $netGst > 0 ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }} text-[10px] font-bold">
                        {{ $netGst >= 0 ? 'Payable' : 'ITC Cr' }}
                    </span>
                </div>
                <div class="text-xl xl:text-2xl font-bold font-mono tabular-nums tracking-tight {{ $netGst > 0 ? 'text-slate-900' : 'text-emerald-700' }}">
                    ₹{{ number_format(abs($netGst), 2) }}
                </div>
                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500 font-mono">
                    <span>Out: ₹{{ number_format($kpis['monthly_output_gst'] ?? 0, 2) }}</span>
                    <span class="text-slate-300">·</span>
                    <span>ITC: ₹{{ number_format($kpis['monthly_input_itc'] ?? 0, 2) }}</span>
                </div>
            </div>

            <!-- 6. Today's Gross Profit -->
            <div class="bg-gradient-to-br from-emerald-50 to-teal-50 rounded-xl p-5 shadow-sm border border-emerald-200 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wide text-emerald-800">Today Gross Profit</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold">Owner</span>
                </div>
                <div class="text-xl xl:text-2xl font-bold font-mono tabular-nums tracking-tight text-emerald-800">
                    ₹{{ number_format($kpis['today_gross_profit'] ?? 0, 2) }}
                </div>
                <div class="text-xs text-emerald-700/80">
                    Net of COGS &amp; returns
                </div>
            </div>
        @endcan
    </div>

    <!-- Interactive Charts Grid (100% Offline Chart.js) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- 1. Last 14 Days Sales Trend -->
        <div class="lg:col-span-8 bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex flex-col">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="font-bold text-slate-900">Last 14 Days Sales Trend</h2>
                    <p class="text-xs text-slate-500">Daily comparison of Retail Counter vs. Wholesale B2B billing (₹)</p>
                </div>
                <div class="flex items-center gap-3 text-[11px] font-medium text-slate-600">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span>Retail</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-indigo-500"></span>Wholesale</span>
                </div>
            </div>
            <div class="relative h-64 w-full">
                <canvas x-ref="salesTrendCanvas"></canvas>
            </div>
        </div>

        <!-- 2. Revenue by Category -->
        <div class="lg:col-span-4 bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="font-bold text-slate-900">Revenue by Category</h2>
                    <p class="text-xs text-slate-500">Share across PVC &amp; hardware categories</p>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-semibold">
                    {{ $categoryBreakdown['scope'] ?? 'This Month' }}
                </span>
            </div>
            <div class="relative h-64 w-full flex items-center justify-center">
                <canvas x-ref="categoryCanvas" x-show="categoryData.values.length > 0"></canvas>
                <div x-show="categoryData.values.length === 0" x-cloak class="text-center text-sm text-slate-400 px-4">
                    No category sales recorded yet. Create a GST bill in POS to populate this chart.
                </div>
            </div>
        </div>

        <!-- 3. Monthly Cash Flow: Invoiced vs Collected -->
        <div class="lg:col-span-12 bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="font-bold text-slate-900">Monthly Cash Flow: Invoiced vs. Collected (Last 6 Months)</h2>
                    <p class="text-xs text-slate-500">Total Tax Invoices billed compared against Cash, UPI, NEFT/RTGS &amp; Cheque payments received</p>
                </div>
                <div class="flex items-center gap-3 text-[11px] font-medium text-slate-600">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-slate-700"></span>Invoiced</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span>Collected</span>
                </div>
            </div>
            <div class="relative h-64 w-full">
                <canvas x-ref="cashFlowCanvas"></canvas>
            </div>
        </div>
    </div>

    <!-- Actionable Operational Tables (Spacious 2-Column + Full-Width Bottom) -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <!-- Left Card: Top 5 Pending Khata Debtors -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-slate-900 text-sm">Top 5 Pending Khata Debtors</h2>
                    <p class="text-[11px] text-slate-500">Highest unpaid tax invoice balances</p>
                </div>
                <a href="{{ route('customers.index') }}" class="text-xs text-indigo-600 hover:underline font-medium whitespace-nowrap">All &rarr;</a>
            </div>
            <div class="overflow-x-auto flex-1">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-2.5">Customer</th>
                            <th class="px-4 py-2.5">Phone</th>
                            <th class="px-4 py-2.5 text-right whitespace-nowrap">Due (₹)</th>
                            <th class="px-4 py-2.5 text-right whitespace-nowrap">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($topDebtors as $debtor)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    {{ $debtor->name }}
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-500 whitespace-nowrap">
                                    {{ $debtor->phone ?: '—' }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs font-bold tabular-nums text-rose-600 whitespace-nowrap">
                                    ₹{{ number_format((float) $debtor->total_due, 2) }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('customers.khata', $debtor) }}"
                                       class="inline-flex items-center px-3 py-1 rounded-md bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 transition">
                                        ₹ Collect
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-xs text-slate-400">
                                    All customer Khata accounts are settled!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right Card: Low & Negative Stock Watchlist -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-slate-900 text-sm">Low &amp; Negative Stock Watchlist</h2>
                    <p class="text-[11px] text-slate-500">{{ $kpis['low_stock_alerts'] }} active item(s) at or below alert qty</p>
                </div>
                <a href="{{ route('products.index', ['low_stock' => 1]) }}" class="text-xs text-indigo-600 hover:underline font-medium whitespace-nowrap">All &rarr;</a>
            </div>
            <div class="overflow-x-auto flex-1">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-2.5">Product</th>
                            <th class="px-4 py-2.5">SKU</th>
                            <th class="px-4 py-2.5 text-right whitespace-nowrap">Stock</th>
                            <th class="px-4 py-2.5 text-right whitespace-nowrap">Alert Qty</th>
                            @can('manage-purchases')
                                <th class="px-4 py-2.5 text-right whitespace-nowrap">Action</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($lowStockProducts as $product)
                            @php
                                $isNeg = (float) $product->current_stock < 0;
                            @endphp
                            <tr class="hover:bg-slate-50/70 {{ $isNeg ? 'bg-rose-50/50' : '' }}">
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    {{ $product->name }}
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-500 whitespace-nowrap">
                                    {{ $product->sku }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs font-bold tabular-nums whitespace-nowrap {{ $isNeg ? 'text-rose-700' : 'text-amber-700' }}">
                                    {{ rtrim(rtrim(number_format((float) $product->current_stock, 3, '.', ''), '0'), '.') ?: '0' }}
                                    <span class="text-[10px] font-sans font-normal text-slate-500">{{ $product->base_unit }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs tabular-nums text-slate-500 whitespace-nowrap">
                                    {{ rtrim(rtrim(number_format((float) $product->low_stock_alert_qty, 3, '.', ''), '0'), '.') ?: '0' }}
                                </td>
                                @can('manage-purchases')
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('purchases.create') }}"
                                           class="inline-flex items-center px-2.5 py-1 rounded-md border border-indigo-200 bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100 transition">
                                            + Restock
                                        </a>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()?->role === 'owner' ? 5 : 4 }}" class="px-4 py-8 text-center text-xs text-slate-400">
                                    All products are well stocked.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Full-Width Bottom Card: E-Way Bills & Recent Invoices -->
        <div class="xl:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-slate-900 text-sm">E-Way Bills &amp; Recent Invoices</h2>
                    <p class="text-[11px] text-slate-500">{{ $kpis['pending_eway_bills'] }} pending E-Way Bill(s) requiring attention alongside your 5 most recent tax invoices</p>
                </div>
                <a href="{{ route('invoices.index') }}" class="text-xs text-indigo-600 hover:underline font-medium whitespace-nowrap">View All Invoices &rarr;</a>
            </div>

            @if($pendingEwayInvoices->isNotEmpty())
                <div class="bg-amber-50/70 border-b border-amber-200 divide-y divide-amber-100">
                    @foreach($pendingEwayInvoices as $inv)
                        <div class="px-5 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <span class="px-2 py-0.5 rounded bg-amber-200 text-amber-900 font-bold text-[10px] shrink-0">E-WAY PENDING</span>
                                <span class="font-mono font-bold text-slate-900">{{ $inv->invoice_no }}</span>
                                <span class="text-slate-400">·</span>
                                <span class="text-slate-800 font-medium">{{ $inv->customer_name }}</span>
                                <span class="font-mono text-[11px] text-slate-500">(POS: {{ $inv->place_of_supply_code }})</span>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <span class="font-mono font-bold tabular-nums text-slate-900">₹{{ number_format((float) $inv->grand_total, 2) }}</span>
                                <a href="{{ route('invoices.eway.json', $inv) }}"
                                   class="px-2.5 py-1 rounded-md bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 whitespace-nowrap">
                                    Download JSON
                                </a>
                                <a href="{{ route('print.show', $inv) }}" target="_blank"
                                   class="px-2.5 py-1 rounded-md border border-slate-300 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 whitespace-nowrap">
                                    Print
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="overflow-x-auto flex-1">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-2.5 whitespace-nowrap">Invoice No</th>
                            <th class="px-4 py-2.5 whitespace-nowrap">Date</th>
                            <th class="px-4 py-2.5">Customer</th>
                            <th class="px-4 py-2.5 whitespace-nowrap">Mode</th>
                            <th class="px-4 py-2.5 whitespace-nowrap">E-Way Status</th>
                            <th class="px-4 py-2.5 text-right whitespace-nowrap">Grand Total (₹)</th>
                            <th class="px-4 py-2.5 text-right whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentInvoices as $inv)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-indigo-700 whitespace-nowrap">
                                    {{ $inv->invoice_no }}
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-600 whitespace-nowrap">
                                    {{ $inv->invoice_date?->format('d-m-Y') }}
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    {{ $inv->customer_name }}
                                </td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap">
                                    <span class="capitalize px-2 py-0.5 rounded-full {{ $inv->billing_mode === 'wholesale' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-700' }} font-medium">
                                        {{ $inv->billing_mode }}
                                    </span>
                                    <span class="ml-1 capitalize text-[11px] text-slate-500">· {{ $inv->payment_status }}</span>
                                </td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap">
                                    @if($inv->eway_bill_no)
                                        <span class="font-mono text-emerald-700 font-semibold">{{ $inv->eway_bill_no }}</span>
                                    @elseif($inv->requires_eway_bill)
                                        <div class="inline-flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold text-[10px]">Required</span>
                                            <a href="{{ route('invoices.eway.json', $inv) }}" class="text-indigo-600 hover:underline font-semibold">JSON</a>
                                        </div>
                                    @else
                                        <span class="text-slate-400">N/A</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs font-bold tabular-nums text-slate-900 whitespace-nowrap">
                                    ₹{{ number_format((float) $inv->grand_total, 2) }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <a href="{{ route('print.show', ['invoice' => $inv, 'format' => 'a4']) }}" target="_blank"
                                       class="inline-block px-2 py-1 text-xs rounded border border-slate-200 text-slate-700 hover:bg-slate-100">A4</a>
                                    <a href="{{ route('print.show', ['invoice' => $inv, 'format' => 'thermal_80mm']) }}" target="_blank"
                                       class="inline-block px-2 py-1 text-xs rounded border border-slate-200 text-slate-700 hover:bg-slate-100">80mm</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-xs text-slate-400">
                                    No tax invoices issued yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function dashboardCockpit(salesTrend, categoryData, cashFlowData) {
    return {
        salesTrend,
        categoryData,
        cashFlowData,
        charts: [],

        initCharts() {
            this.$nextTick(() => {
                if (typeof window.Chart === 'undefined') {
                    return;
                }

                // Destroy existing chart instances if re-initialized
                this.charts.forEach(c => c.destroy());
                this.charts = [];

                const inrTick = (value) => {
                    const n = Number(value) || 0;
                    if (Math.abs(n) >= 100000) return '₹' + (n / 100000).toFixed(1) + 'L';
                    if (Math.abs(n) >= 1000) return '₹' + (n / 1000).toFixed(0) + 'k';
                    return '₹' + n;
                };

                // 1. Last 14 Days Sales Trend (Grouped Bar)
                if (this.$refs.salesTrendCanvas) {
                    this.charts.push(new window.Chart(this.$refs.salesTrendCanvas, {
                        type: 'bar',
                        data: {
                            labels: this.salesTrend.labels,
                            datasets: [
                                {
                                    label: 'Retail Counter (₹)',
                                    data: this.salesTrend.retail,
                                    backgroundColor: 'rgba(16, 185, 129, 0.85)',
                                    borderRadius: 4,
                                    maxBarThickness: 18,
                                },
                                {
                                    label: 'Wholesale B2B (₹)',
                                    data: this.salesTrend.wholesale,
                                    backgroundColor: 'rgba(99, 102, 241, 0.85)',
                                    borderRadius: 4,
                                    maxBarThickness: 18,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => `${ctx.dataset.label}: ₹${Number(ctx.parsed.y || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}`,
                                    },
                                },
                            },
                            scales: {
                                x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                                y: { beginAtZero: true, ticks: { callback: inrTick, font: { size: 10 } }, grid: { color: '#f1f5f9' } },
                            },
                        },
                    }));
                }

                // 2. Revenue by Category (Doughnut)
                if (this.$refs.categoryCanvas && this.categoryData.values.length > 0) {
                    this.charts.push(new window.Chart(this.$refs.categoryCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: this.categoryData.labels,
                            datasets: [{
                                data: this.categoryData.values,
                                backgroundColor: [
                                    '#10b981', '#6366f1', '#f59e0b', '#0ea5e9',
                                    '#f43f5e', '#8b5cf6', '#14b8a6', '#64748b',
                                ],
                                borderWidth: 2,
                                borderColor: '#ffffff',
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '62%',
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { boxWidth: 10, font: { size: 10 }, padding: 10 },
                                },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => `${ctx.label}: ₹${Number(ctx.parsed || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}`,
                                    },
                                },
                            },
                        },
                    }));
                }

                // 3. Monthly Cash Flow: Invoiced vs Collected
                if (this.$refs.cashFlowCanvas) {
                    this.charts.push(new window.Chart(this.$refs.cashFlowCanvas, {
                        type: 'bar',
                        data: {
                            labels: this.cashFlowData.labels,
                            datasets: [
                                {
                                    label: 'Invoiced (₹)',
                                    data: this.cashFlowData.invoiced,
                                    backgroundColor: 'rgba(51, 65, 85, 0.85)',
                                    borderRadius: 5,
                                    maxBarThickness: 32,
                                },
                                {
                                    label: 'Collected (₹)',
                                    data: this.cashFlowData.collected,
                                    backgroundColor: 'rgba(16, 185, 129, 0.85)',
                                    borderRadius: 5,
                                    maxBarThickness: 32,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => `${ctx.dataset.label}: ₹${Number(ctx.parsed.y || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}`,
                                    },
                                },
                            },
                            scales: {
                                x: { grid: { display: false }, ticks: { font: { size: 11 } } },
                                y: { beginAtZero: true, ticks: { callback: inrTick, font: { size: 10 } }, grid: { color: '#f1f5f9' } },
                            },
                        },
                    }));
                }
            });
        },
    };
}
</script>
@endsection
