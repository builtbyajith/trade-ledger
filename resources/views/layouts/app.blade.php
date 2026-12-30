@php
    $currentUser = auth()->user();
    $userName = $currentUser->name ?? 'User';
    $userEmail = $currentUser->email ?? '';
    $userRole = $currentUser->role ?? 'staff';
    $nameParts = preg_split('/\s+/', trim($userName));
    $initials = strtoupper(
        count($nameParts) >= 2
            ? mb_substr($nameParts[0], 0, 1) . mb_substr($nameParts[1], 0, 1)
            : mb_substr($userName, 0, 2)
    );
    $shopName = $shopSetting->shop_name ?? config('app.name', 'HardLedger');
    $nowFy = now()->month >= 4
        ? 'FY ' . now()->format('y') . '-' . now()->addYear()->format('y')
        : 'FY ' . now()->subYear()->format('y') . '-' . now()->format('y');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $shopName) — Billing &amp; GST</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.ico') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900 antialiased"
      x-data="{
          sidebarCollapsed: {{ request()->routeIs('pos.*') ? 'true' : 'false' }},
          mobileNavOpen: false,
      }"
      @keydown.escape.window="mobileNavOpen = false">

<!-- Desktop Fixed Sidebar (lg+ only) -->
<aside class="hidden lg:flex lg:flex-col lg:fixed lg:inset-y-0 lg:left-0 lg:h-screen bg-slate-900 text-slate-200 z-40 transition-all duration-200 print:hidden"
       :class="sidebarCollapsed ? 'lg:w-16' : 'lg:w-64'">

    <!-- Pinned Brand Header -->
    <div class="h-14 px-3 border-b border-slate-800 flex items-center justify-between gap-2 shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0" :title="sidebarCollapsed ? @js($shopName) : ''">
            <span class="w-9 h-9 rounded-lg bg-emerald-600 text-white font-extrabold text-sm flex items-center justify-center shrink-0">
                {{ strtoupper(mb_substr($shopName, 0, 2)) }}
            </span>
            <div class="min-w-0" x-show="!sidebarCollapsed">
                <div class="text-sm font-bold tracking-tight text-white truncate">{{ $shopName }}</div>
                <div class="text-[10px] text-slate-400 truncate">TN GST ({{ $shopSetting->state_code ?? '33' }}) · Offline POS</div>
            </div>
        </a>
        <button type="button"
                x-show="!sidebarCollapsed"
                @click="sidebarCollapsed = true"
                title="Collapse sidebar"
                class="text-slate-400 hover:text-white p-1 rounded hover:bg-slate-800 transition cursor-pointer shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
        </button>
    </div>

    <!-- Independently Scrollable Navigation -->
    <nav class="flex-1 overflow-y-auto px-2 py-3 space-y-1 text-sm">
        <a href="{{ route('dashboard') }}" title="Dashboard"
           class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}"
           :class="sidebarCollapsed ? 'justify-center' : ''">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
        </a>

        <a href="{{ route('pos.create') }}" title="New Billing / POS"
           class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg {{ request()->routeIs('pos.*') ? 'bg-emerald-600 text-white font-semibold' : 'bg-emerald-700/30 text-emerald-300 hover:bg-emerald-600 hover:text-white' }}"
           :class="sidebarCollapsed ? 'justify-center' : ''">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 12h8"/><path d="M12 8v8"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">New Billing / POS</span>
        </a>

        <a href="{{ route('invoices.index') }}" title="Sales & Estimates"
           class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg {{ request()->routeIs('invoices.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}"
           :class="sidebarCollapsed ? 'justify-center' : ''">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">
                @can('manage-credit-notes') Sales, Estimates &amp; CN @else Sales &amp; Estimates @endcan
            </span>
        </a>

        <a href="{{ route('customers.index') }}" title="Customers & Khata"
           class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg {{ request()->routeIs('customers.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}"
           :class="sidebarCollapsed ? 'justify-center' : ''">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Customers &amp; Khata</span>
        </a>

        <a href="{{ route('products.index') }}" title="Products & Barcodes"
           class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg {{ request()->routeIs('products.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}"
           :class="sidebarCollapsed ? 'justify-center' : ''">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Products &amp; Barcodes</span>
        </a>

        <a href="{{ route('stock-ledger.index') }}" title="Stock Ledger"
           class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg {{ request()->routeIs('stock-ledger.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}"
           :class="sidebarCollapsed ? 'justify-center' : ''">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Stock Ledger @can('is-owner') &amp; Damage @endcan</span>
        </a>

        <a href="{{ route('categories.index') }}" title="Categories"
           class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg {{ request()->routeIs('categories.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}"
           :class="sidebarCollapsed ? 'justify-center' : ''">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2H2v10l9.29 9.29a1 1 0 0 0 1.41 0l8.59-8.59a1 1 0 0 0 0-1.41Z"/><circle cx="7" cy="7" r="1"/></svg>
            <span x-show="!sidebarCollapsed" class="truncate">Categories</span>
        </a>

        @can('is-owner')
            <div x-show="!sidebarCollapsed" class="pt-4 pb-1 px-2.5 text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Owner Only</div>
            <div x-show="sidebarCollapsed" class="my-2 border-t border-slate-800"></div>

            <a href="{{ route('purchases.index') }}" title="Purchases & Stock-In"
               class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg {{ request()->routeIs('purchases.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                <span x-show="!sidebarCollapsed" class="truncate">Purchases &amp; Stock-In</span>
            </a>

            <a href="{{ route('purchase-returns.index') }}" title="Debit Notes (Vendor Returns)"
               class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg {{ request()->routeIs('purchase-returns.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11"/></svg>
                <span x-show="!sidebarCollapsed" class="truncate">Debit Notes (Vendor Returns)</span>
            </a>

            <a href="{{ route('suppliers.index') }}" title="Suppliers"
               class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg {{ request()->routeIs('suppliers.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
                <span x-show="!sidebarCollapsed" class="truncate">Suppliers</span>
            </a>

            <a href="{{ route('reports.index') }}" title="GST Reports & Exports"
               class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg {{ request()->routeIs('reports.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                <span x-show="!sidebarCollapsed" class="truncate">GST Reports &amp; Exports</span>
            </a>

            <a href="{{ route('settings.edit') }}" title="Shop & Printer Settings"
               class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                <span x-show="!sidebarCollapsed" class="truncate">Shop &amp; Printer Settings</span>
            </a>
        @endcan
    </nav>

    <!-- Pinned Sidebar Footer -->
    <div class="px-3 py-3 border-t border-slate-800 text-[11px] text-slate-400 shrink-0 flex items-center justify-between gap-2">
        <span x-show="!sidebarCollapsed" class="font-mono">{{ $nowFy }} · Offline</span>
        <span x-show="sidebarCollapsed" class="mx-auto font-mono text-[10px]">{{ str_replace('FY ', '', $nowFy) }}</span>
        <button type="button"
                x-show="!sidebarCollapsed"
                @click="sidebarCollapsed = true"
                class="sr-only">Collapse</button>
    </div>
</aside>

<!-- Mobile & Tablet Slide-Over Drawer (< lg) -->
<div x-show="mobileNavOpen" x-cloak class="lg:hidden fixed inset-0 z-50 flex print:hidden">
    <!-- Semi-transparent backdrop -->
    <div x-show="mobileNavOpen"
         x-transition.opacity
         @click="mobileNavOpen = false"
         class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>

    <!-- Drawer Panel -->
    <aside x-show="mobileNavOpen"
           x-transition:enter="transform transition ease-out duration-200"
           x-transition:enter-start="-translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transform transition ease-in duration-150"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="-translate-x-full"
           @click.outside="mobileNavOpen = false"
           class="relative z-10 w-72 max-w-[85vw] h-full bg-slate-900 text-slate-200 flex flex-col shadow-2xl">

        <div class="h-14 px-4 border-b border-slate-800 flex items-center justify-between gap-2 shrink-0">
            <div class="min-w-0">
                <div class="text-base font-bold text-white truncate">{{ $shopName }}</div>
                <div class="text-[11px] text-slate-400">TN GST ({{ $shopSetting->state_code ?? '33' }}) · {{ $nowFy }}</div>
            </div>
            <button type="button"
                    @click="mobileNavOpen = false"
                    aria-label="Close navigation"
                    class="w-8 h-8 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white flex items-center justify-center text-xl leading-none cursor-pointer">
                &times;
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
            <a href="{{ route('dashboard') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">Dashboard</a>
            <a href="{{ route('pos.create') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('pos.*') ? 'bg-emerald-600 text-white font-semibold' : 'bg-emerald-700/30 text-emerald-300 hover:bg-emerald-600 hover:text-white' }}">+ New Billing / POS</a>
            <a href="{{ route('invoices.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('invoices.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">
                @can('manage-credit-notes') Sales, Estimates &amp; CN @else Sales &amp; Estimates @endcan
            </a>
            <a href="{{ route('customers.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('customers.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">Customers &amp; Khata</a>
            <a href="{{ route('products.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('products.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">Products &amp; Barcodes</a>
            <a href="{{ route('stock-ledger.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('stock-ledger.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">Stock Ledger @can('is-owner') &amp; Damage @endcan</a>
            <a href="{{ route('categories.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('categories.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">Categories</a>

            @can('is-owner')
                <div class="pt-4 pb-1 px-3 text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Owner Only</div>
                <a href="{{ route('purchases.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('purchases.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">Purchases &amp; Stock-In</a>
                <a href="{{ route('purchase-returns.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('purchase-returns.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">Debit Notes (Vendor Returns)</a>
                <a href="{{ route('suppliers.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('suppliers.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">Suppliers</a>
                <a href="{{ route('reports.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('reports.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">GST Reports &amp; Exports</a>
                <a href="{{ route('settings.edit') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60' }}">Shop &amp; Printer Settings</a>
            @endcan
        </nav>

        <div class="p-4 border-t border-slate-800 text-xs flex items-center justify-between gap-2 shrink-0">
            <div class="min-w-0">
                <div class="font-semibold text-white truncate">{{ $userName }}</div>
                <div class="text-[11px] uppercase text-slate-400">{{ $userRole }}</div>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-slate-200 hover:bg-rose-600 hover:text-white transition cursor-pointer">
                    Logout
                </button>
            </form>
        </div>
    </aside>
</div>

<!-- Main Shell (independently scrolls beside fixed desktop sidebar) -->
<div class="min-h-screen flex flex-col transition-all duration-200"
     :class="sidebarCollapsed ? 'lg:pl-16' : 'lg:pl-64'">

    <!-- Sticky Top Header Bar -->
    <header class="h-14 bg-white border-b border-slate-200 px-3 sm:px-4 flex items-center justify-between gap-2 shrink-0 sticky top-0 z-30 print:hidden">
        <div class="flex items-center gap-2.5 min-w-0">
            <!-- Mobile/Tablet Drawer Trigger (< lg) -->
            <button type="button"
                    @click="mobileNavOpen = true"
                    title="Open navigation menu"
                    class="lg:hidden w-9 h-9 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 flex items-center justify-center text-slate-700 text-lg leading-none shrink-0 cursor-pointer">
                &#9776;
            </button>

            <!-- Desktop Sidebar Collapse/Expand Toggle (lg+) -->
            <button type="button"
                    @click="sidebarCollapsed = !sidebarCollapsed"
                    title="Toggle sidebar width"
                    class="hidden lg:flex w-9 h-9 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 items-center justify-center text-slate-700 text-base leading-none shrink-0 cursor-pointer">
                &#9776;
            </button>

            <span class="font-semibold text-sm sm:text-base text-slate-800 truncate">
                @yield('title', $shopName)
            </span>
        </div>

        <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
            <!-- How It Works / Guide Button -->
            <button type="button"
                    @click="$dispatch('open-user-guide')"
                    title="How It Works / User Guide"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-indigo-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                </svg>
                <span class="hidden md:inline">How It Works</span>
            </button>

            @if(config('app.demo_mode'))
                <!-- Setup & Feedback Checklist Button + One-Time Spotlight Callout -->
                <div class="relative"
                     x-data="{
                        showHint: false,
                        init() {
                            try {
                                this.showHint = localStorage.getItem('demo_checklist_hint_dismissed') !== '1';
                            } catch (e) {
                                this.showHint = false;
                            }
                        },
                        dismissHint() {
                            this.showHint = false;
                            try {
                                localStorage.setItem('demo_checklist_hint_dismissed', '1');
                            } catch (e) {}
                        },
                        openChecklist() {
                            this.dismissHint();
                            this.$dispatch('open-demo-checklist');
                        }
                     }">
                    <button type="button"
                            @click="openChecklist()"
                            title="Setup & Feedback Checklist"
                            class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-xs font-bold shadow-sm border border-emerald-500/40 transition cursor-pointer">
                        <span class="relative flex h-2 w-2 shrink-0">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-300 opacity-90"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-400"></span>
                        </span>
                        <span class="hidden sm:inline whitespace-nowrap">Setup &amp; Feedback Checklist</span>
                        <span class="sm:hidden whitespace-nowrap">Checklist</span>
                    </button>

                    <!-- One-Time Dismissible Spotlight Callout -->
                    <div x-show="showHint"
                         x-cloak
                         x-transition.opacity.duration.200ms
                         class="absolute right-0 top-[calc(100%+10px)] w-72 sm:w-80 max-w-[calc(100vw-24px)] bg-slate-900 text-white rounded-xl shadow-2xl border border-amber-400/50 p-3.5 z-50">
                        <div class="absolute -top-1.5 right-6 w-3 h-3 bg-slate-900 border-l border-t border-amber-400/50 rotate-45"></div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="space-y-1.5">
                                <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-extrabold uppercase tracking-wide">
                                    Quick Tip
                                </div>
                                <p class="text-xs leading-relaxed text-slate-100">
                                    Welcome to the Demo! Explore the POS, billing, and reports—when you're done, click this button to fill out your shop preferences &amp; feedback.
                                </p>
                            </div>
                            <button type="button"
                                    @click="dismissHint()"
                                    aria-label="Dismiss tip"
                                    class="text-slate-400 hover:text-white text-lg leading-none cursor-pointer shrink-0">
                                &times;
                            </button>
                        </div>
                        <div class="mt-2.5 flex justify-end">
                            <button type="button"
                                    @click="dismissHint()"
                                    class="px-3 py-1 rounded-md bg-amber-400 hover:bg-amber-300 text-slate-950 text-[11px] font-bold cursor-pointer transition">
                                Got it
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Circular User Avatar with Hover + Click Dropdown -->
            <div class="relative"
                 x-data="{ open: false, pinned: false }"
                 @mouseenter="open = true"
                 @mouseleave="if (!pinned) open = false"
                 @click.outside="open = false; pinned = false"
                 @keydown.escape.window="open = false; pinned = false">
                <button type="button"
                        @click="pinned = !pinned; open = pinned"
                        aria-label="Account menu"
                        title="{{ $userName }} ({{ ucfirst($userRole) }})"
                        class="relative w-9 h-9 rounded-full flex items-center justify-center text-xs font-extrabold tracking-tight text-white shadow-sm ring-2 transition cursor-pointer {{ $userRole === 'owner' ? 'bg-emerald-700 ring-emerald-400 hover:ring-emerald-500' : 'bg-indigo-700 ring-indigo-300 hover:ring-indigo-400' }}">
                    {{ $initials }}
                    <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full border-2 border-white {{ $userRole === 'owner' ? 'bg-amber-400' : 'bg-sky-400' }}"
                          title="{{ ucfirst($userRole) }}"></span>
                </button>

                <!-- Hover bridge + Dropdown -->
                <div x-show="open"
                     x-cloak
                     x-transition.opacity.duration.150ms
                     class="absolute right-0 top-full pt-2 w-60 z-50">
                    <div class="bg-white rounded-xl shadow-xl border border-slate-200 overflow-hidden">
                        <div class="px-4 py-3 bg-slate-50 border-b border-slate-100">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-sm text-slate-900 truncate">{{ $userName }}</span>
                                <span class="uppercase px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $userRole === 'owner' ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800' }}">
                                    {{ $userRole }}
                                </span>
                            </div>
                            @if($userEmail)
                                <div class="text-xs text-slate-500 truncate mt-0.5">{{ $userEmail }}</div>
                            @endif
                        </div>

                        <div class="py-1.5 text-sm">
                            @can('is-owner')
                                <a href="{{ route('settings.edit') }}"
                                   class="flex items-center gap-2 px-4 py-2 text-slate-700 hover:bg-slate-50 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                                    <span>Shop Settings</span>
                                </a>
                            @endcan

                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="w-full flex items-center gap-2 px-4 py-2 text-rose-600 hover:bg-rose-50 font-medium transition cursor-pointer">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 min-w-0">
        @if(session('success'))
            <div class="m-3 sm:m-4 px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="m-3 sm:m-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>
</div>

<div class="print:hidden">
    <x-user-guide-modal />
</div>
@can('is-owner')
    <div class="print:hidden">
        <x-ai-assistant-widget />
    </div>
@endcan
@if(config('app.demo_mode'))
    <div class="print:hidden">
        <x-demo-checklist-widget />
    </div>
@endif
</body>
</html>
