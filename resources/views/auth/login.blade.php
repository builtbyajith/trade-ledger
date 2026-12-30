<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — HardLedger</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name', 'HardLedger') }}">
    <meta property="og:title" content="HardLedger — Wholesale & Retail GST Billing, E-Way Bill & Inventory POS">
    <meta property="og:description" content="Offline-first GST Billing (CGST/SGST/IGST), NIC E-Way Bill JSON, Khata Credit Ledger & Multi-Printer POS for Hardware & PVC Stores.">
    <meta property="og:url" content="{{ url('/login') }}">
    <meta property="og:image" content="{{ asset('og-preview.png') }}">
    <meta property="og:image:secure_url" content="{{ asset('og-preview.png') }}">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="HardLedger — Wholesale & Retail GST Billing, E-Way Bill & Inventory POS">
    <meta name="twitter:description" content="Offline-first GST Billing (CGST/SGST/IGST), NIC E-Way Bill JSON, Khata Credit Ledger & Multi-Printer POS for Hardware & PVC Stores.">
    <meta name="twitter:image" content="{{ asset('og-preview.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-900 flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl overflow-hidden">
        <!-- Header -->
        <div class="bg-slate-800 px-6 py-5 text-white">
            <h1 class="text-xl font-bold tracking-tight">HardLedger</h1>
            <p class="text-xs text-slate-400 mt-0.5">Wholesale & Retail GST Billing · Offline POS</p>
        </div>

        <!-- Form -->
        <form action="{{ route('login.post') }}" method="POST" class="p-6 space-y-4">
            @csrf

            @if($errors->any())
                <div class="px-3 py-2.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            <div>
                <label for="email" class="block text-xs font-medium text-slate-700 mb-1">Email Address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       placeholder="owner@pvcledger.local"
                       class="w-full border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-slate-700 mb-1">Password</label>
                <input id="password" type="password" name="password" required
                       placeholder="••••••••"
                       class="w-full border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                <input type="checkbox" name="remember" value="1"
                       class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>Keep me signed in on this PC</span>
            </label>

            <button type="submit"
                    class="w-full py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">
                Sign In
            </button>

            <div class="pt-3 border-t border-slate-100 text-[11px] text-slate-400 space-y-0.5 font-mono">
                <div>Owner: owner@pvcledger.local / owner1234</div>
                <div>Staff: staff@pvcledger.local / staff1234</div>
            </div>
        </form>
    </div>
</body>
</html>