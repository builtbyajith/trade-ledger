@extends('layouts.app')

@section('title', 'Supplier Ledger — ' . $supplier->name)

@section('content')
<div class="p-6 space-y-5 max-w-6xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('suppliers.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; Back to Suppliers</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">{{ $supplier->name }} — Payable Ledger</h1>
            <p class="text-sm font-mono text-slate-500">GSTIN: {{ $supplier->gstin ?: 'Unregistered' }} · State: {{ $supplier->state_code }}</p>
        </div>
        <div class="text-right">
            <div class="text-xs text-slate-500 uppercase">Closing Payable</div>
            <div class="text-2xl font-bold font-mono {{ $statement['closing_balance'] > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                ₹{{ number_format(abs($statement['closing_balance']), 2) }}
                {{ $statement['closing_balance'] > 0 ? 'Cr' : ($statement['closing_balance'] < 0 ? 'Dr' : '') }}
            </div>
        </div>
    </div>

    <!-- Record Payout Form -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
        <h2 class="text-xs font-bold text-slate-700 uppercase mb-3">Record Supplier Payout</h2>
        <form method="POST" action="{{ route('suppliers.payments.store', $supplier) }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs text-slate-600 mb-1">Date *</label>
                <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-mono">
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">Amount (₹) *</label>
                <input type="number" step="0.01" min="0.01" name="amount" required class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-mono">
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">Mode *</label>
                <select name="payment_mode" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                    <option value="Cash">Cash</option>
                    <option value="NEFT/RTGS">NEFT/RTGS</option>
                    <option value="UPI">UPI</option>
                    <option value="Cheque">Cheque</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">Against Bill (Opt)</label>
                <select name="purchase_id" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                    <option value="">Lump-Sum</option>
                    @foreach($unpaidPurchases as $p)
                        <option value="{{ $p->id }}">{{ $p->supplier_invoice_no }} (Due ₹{{ number_format($p->balance_due, 2) }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">Ref No</label>
                <input type="text" name="reference_no" placeholder="UTR / Chq No" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs font-mono">
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                Save Payout
            </button>
        </form>
    </div>

    <!-- Chronological Statement -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Reference</th>
                    <th class="px-4 py-3">Particulars</th>
                    <th class="px-4 py-3 text-right">Paid / Return (Dr)</th>
                    <th class="px-4 py-3 text-right">Billed (Cr)</th>
                    <th class="px-4 py-3 text-right">Payable Balance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($statement['rows'] as $row)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $row['date']->format('d-m-Y') }}</td>
                        <td class="px-4 py-3 font-mono text-xs font-medium">{{ $row['reference'] }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $row['description'] }}</td>
                        <td class="px-4 py-3 text-right font-mono text-emerald-700">
                            {{ $row['debit'] > 0 ? '₹' . number_format($row['debit'], 2) : '—' }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-rose-600">
                            {{ $row['credit'] > 0 ? '₹' . number_format($row['credit'], 2) : '—' }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold">
                            ₹{{ number_format(abs($row['running_balance']), 2) }}
                            {{ $row['running_balance'] > 0 ? 'Cr' : ($row['running_balance'] < 0 ? 'Dr' : '') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-400">No ledger entries yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>
@endsection