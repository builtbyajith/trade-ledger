<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $shopSetting->shop_name ?? 'Trade Ledger') — Billing &amp; GST</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900 antialiased"
      x-data="{ sidebarOpen: {{ request()->routeIs('pos.*') ? 'false' : 'true' }} }">
<div class="min-h-screen flex">
    <!-- Collapsible Sidebar -->
    <aside x-show="sidebarOpen" x-cloak
           class="w-64 bg-slate-900 text-slate-200 flex flex-col shrink-0 transition-all duration-150">
        <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-lg font-bold tracking-tight text-white truncate"
                     title="{{ $shopSetting->shop_name ?? 'Trade Ledger' }}">
                    {{ $shopSetting->shop_name ?? 'Trade Ledger' }}
                </div>
                <div class="text-xs text-slate-400">Tamil Nadu GST (33) · Offline POS</div>
            </div>
            <button type="button" @click="sidebarOpen = false"
                    title="Collapse sidebar"
                    class="text-slate-400 hover:text-white text-lg leading-none px-1">
                &times;
            </button>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 text-sm overflow-y-auto">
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
                Sales, Estimates &amp; CN
            </a>
            <a href="{{ route('customers.index') }}"
               class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('customers.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                Customers &amp; Khata
            </a>
            <a href="{{ route('products.index') }}"
               class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('products.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                Products &amp; Barcodes
            </a>
            <a href="{{ route('stock-ledger.index') }}"
                class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('stock-ledger.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                    <span>Stock Ledger &amp; Damage</span>
            </a>
            <a href="{{ route('categories.index') }}"
               class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('categories.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                Categories
            </a>

            
            @can('is-owner')
                <div class="pt-4 pb-1 px-3 text-[11px] uppercase tracking-wider text-slate-500">Owner Only</div>
                @can('manage-purchases')
                    {{-- existing Purchase Entry link --}}
                    <a href="{{ route('suppliers.index') }}"
                    class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('suppliers.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                        <span>Suppliers</span>
                    </a>
                @endcan
                <a href="{{ route('purchases.index') }}"
                   class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('purchases.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                    Purchases (GSTR-2B ITC)
                </a>
                <a href="{{ route('reports.index') }}"
                   class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('reports.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                    GST Reports &amp; Exports
                </a>
                <a href="{{ route('settings.edit') }}"
                   class="flex items-center px-3 py-2 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                    Shop &amp; Printer Settings
                </a>
            @endcan
            
        </nav>

        <div class="p-4 border-t border-slate-800 text-xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="font-medium text-white truncate">{{ auth()->user()->name ?? 'User' }}</div>
                <div class="uppercase text-slate-400">{{ auth()->user()->role ?? 'staff' }}</div>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit"
                        class="px-2.5 py-1 rounded bg-slate-800 text-slate-300 hover:bg-rose-600 hover:text-white transition">
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Column -->
    <div class="flex-1 min-w-0 flex flex-col">
        <!-- Top Header with Sidebar Toggle -->
        <header class="h-12 bg-white border-b border-slate-200 px-4 flex items-center justify-between gap-3 shrink-0 sticky top-0 z-30">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="sidebarOpen = !sidebarOpen"
                        title="Toggle sidebar"
                        class="w-8 h-8 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 flex items-center justify-center text-slate-700 text-base leading-none shrink-0">
                    &#9776;
                </button>
                <span class="font-semibold text-sm text-slate-800 truncate">
                    @yield('title', $shopSetting->shop_name ?? 'Trade Ledger')
                </span>
            </div>

            <div class="flex items-center gap-3 text-xs text-slate-500 shrink-0">
                <span class="hidden sm:inline font-medium text-slate-700">{{ auth()->user()->name ?? 'User' }}</span>
                <span class="uppercase px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">
                    {{ auth()->user()->role ?? 'staff' }}
                </span>
            </div>
        </header>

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
</div>
</body>
</html>