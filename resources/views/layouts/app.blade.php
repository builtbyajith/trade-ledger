<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PVC-Ledger') — Billing & GST</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
<div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-slate-200 flex flex-col shrink-0">
        <div class="px-5 py-4 border-b border-slate-800">
            <div class="text-lg font-bold tracking-tight text-white">PVC-Ledger</div>
            <div class="text-xs text-slate-400">Tamil Nadu GST (33) · Offline POS</div>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 text-sm">
            <a href="{{ route('dashboard') }}"
               class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                Dashboard
            </a>
            <a href="{{ route('pos.create') }}"
               class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('pos.*') ? 'bg-emerald-600 text-white font-semibold' : 'bg-emerald-700/30 text-emerald-300 hover:bg-emerald-600 hover:text-white' }}">
                + New Billing / POS
            </a>
            <a href="{{ route('invoices.index') }}"
               class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('invoices.*', 'credit-notes.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                Sales, Estimates & CN
            </a>
            <a href="{{ route('customers.index') }}"
               class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('customers.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                Customers & Khata
            </a>
            <a href="{{ route('products.index') }}"
               class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('products.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                Products & Barcodes
            </a>
            <a href="{{ route('categories.index') }}"
               class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('categories.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                Categories
            </a>

            @can('is-owner')
                <div class="pt-4 pb-1 px-3 text-[11px] uppercase tracking-wider text-slate-500">Owner Only</div>
                <a href="{{ route('purchases.index') }}"
                   class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('purchases.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                    Purchases (GSTR-2B ITC)
                </a>
                <a href="{{ route('reports.index') }}"
                   class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('reports.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                    GST Reports & Exports
                </a>
                <a href="{{ route('settings.edit') }}"
                   class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                    Shop & Printer Settings
                </a>
            @endcan
        </nav>

        <div class="p-4 border-t border-slate-800 text-xs flex items-center justify-between">
            <div>
                <div class="font-medium text-white">{{ auth()->user()->name ?? 'User' }}</div>
                <div class="uppercase text-slate-400">{{ auth()->user()->role ?? 'staff' }}</div>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 min-w-0 overflow-y-auto">
        @if(session('success'))
            <div class="m-4 px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="m-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>