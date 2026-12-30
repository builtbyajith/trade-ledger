@extends('layouts.app')

@section('title', 'Supplier Track Record — ' . $supplier->name)

@section('content')
<div x-data="{ tab: 'ledger' }" class="p-6 space-y-5 max-w-7xl">

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('suppliers.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; Back to Suppliers</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $supplier->name }}</h1>
            <p class="text-xs font-mono text-slate-500">
                GSTIN: {{ $supplier->gstin ?: 'Unregistered' }} ({{ $supplier->state_code }})
                @if($supplier->phone) · Ph: {{ $supplier->phone }} @endif
            </p>
        </div>

        <div class="flex items-center gap-3">
            <div class="text-right">
                <div class="text-[11px] text-slate-500 uppercase">Closing Payable</div>
                <div class="text-2xl font-bold font-mono {{ $statement['closing_balance'] > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                    ₹{{ number_format(abs($statement['closing_balance']), 2) }}
                    {{ $statement['closing_balance'] > 0 ? 'Cr' : ($statement['closing_balance'] < 0 ? 'Dr' : '') }}
                </div>
            </div>
            <a href="{{ route('suppliers.statement.print', ['supplier' => $supplier, 'from' => request('from'), 'to' => request('to')]) }}"
               target="_blank"
               class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-50">
                Print A4 Statement
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">{{ session('success') }}</div>
    @endif

    <!-- Record Payout Form -->
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-bold text-slate-700 uppercase mb-3">Record Supplier Payout</div>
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
                <label class="block text-xs text-slate-600 mb-1">Allocate To</label>
                <select name="purchase_id" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                    <option value="">Oldest Unpaid (FIFO)</option>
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

    <!-- Tabs -->
    <div class="flex gap-2 border-b border-slate-200 overflow-x-auto">
        <button type="button" @click="tab = 'ledger'"
                :class="tab === 'ledger' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500'"
                class="px-4 py-2 border-b-2 text-sm whitespace-nowrap">
            Chronological Ledger Statement
        </button>
        <button type="button" @click="tab = 'purchases'"
                :class="tab === 'purchases' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500'"
                class="px-4 py-2 border-b-2 text-sm whitespace-nowrap">
            Purchase Bills &amp; Batch History ({{ $purchases->count() }})
        </button>
        <button type="button" @click="tab = 'payments'"
                :class="tab === 'payments' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500'"
                class="px-4 py-2 border-b-2 text-sm whitespace-nowrap">
            Payments &amp; Damaged Returns ({{ $payments->count() + $returns->count() }})
        </button>
    </div>

    <!-- Tab 1: Chronological Ledger -->
    <div x-show="tab === 'ledger'" class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Reference</th>
                    <th class="px-4 py-3">Particulars</th>
                    <th class="px-4 py-3 text-right">Paid / Return (Dr)</th>
                    <th class="px-4 py-3 text-right">Billed (Cr)</th>
                    <th class="px-4 py-3 text-right">Running Payable</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($statement['rows'] as $row)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $row['date']->format('d-m-Y') }}</td>
                        <td class="px-4 py-3 font-mono text-xs">
                            @if($row['url'])
                                <a href="{{ $row['url'] }}" class="text-indigo-600 hover:underline">{{ $row['reference'] }}</a>
                            @else
                                {{ $row['reference'] }}
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $row['description'] }}</td>
                        <td class="px-4 py-3 text-right font-mono text-emerald-700">{{ $row['debit'] > 0 ? '₹' . number_format($row['debit'], 2) : '—' }}</td>
                        <td class="px-4 py-3 text-right font-mono text-rose-600">{{ $row['credit'] > 0 ? '₹' . number_format($row['credit'], 2) : '—' }}</td>
                        <td class="px-4 py-3 text-right font-mono font-bold">
                            ₹{{ number_format(abs($row['running_balance']), 2) }}
                            {{ $row['running_balance'] > 0 ? 'Cr' : ($row['running_balance'] < 0 ? 'Dr' : '') }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No ledger entries found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Tab 2: Purchases -->
    <div x-show="tab === 'purchases'" x-cloak class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Supplier Invoice</th>
                    <th class="px-4 py-3 text-right">Items</th>
                    <th class="px-4 py-3 text-right">Grand Total</th>
                    <th class="px-4 py-3 text-right">Paid</th>
                    <th class="px-4 py-3 text-right">Due</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($purchases as $p)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $p->invoice_date->format('d-m-Y') }}</td>
                        <td class="px-4 py-3 font-mono text-xs">
                            <a href="{{ route('purchases.show', $p) }}" class="text-indigo-600 hover:underline">{{ $p->supplier_invoice_no }}</a>
                        </td>
                        <td class="px-4 py-3 text-right font-mono">{{ $p->items_count }}</td>
                        <td class="px-4 py-3 text-right font-mono font-semibold">₹{{ number_format($p->grand_total, 2) }}</td>
                        <td class="px-4 py-3 text-right font-mono text-emerald-700">₹{{ number_format($p->paid_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right font-mono text-rose-600">₹{{ number_format($p->balance_due, 2) }}</td>
                        <td class="px-4 py-3 text-xs uppercase font-semibold">{{ $p->payment_status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No purchase bills yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Tab 3: Payments & Returns -->
    <div x-show="tab === 'payments'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 font-semibold text-sm text-slate-800">Payments Made</div>
            <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-left text-slate-500 uppercase">
                    <tr><th class="px-3 py-2">Date</th><th class="px-3 py-2">Mode / Ref</th><th class="px-3 py-2 text-right">Amount</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $pay)
                        <tr>
                            <td class="px-3 py-2 font-mono">{{ $pay->payment_date->format('d-m-Y') }}</td>
                            <td class="px-3 py-2">{{ $pay->payment_mode }} {{ $pay->reference_no ? "({$pay->reference_no})" : '' }}</td>
                            <td class="px-3 py-2 text-right font-mono font-semibold text-emerald-700">₹{{ number_format($pay->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-3 py-6 text-center text-slate-400">No payouts recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 font-semibold text-sm text-slate-800">Damaged Returns / Debit Notes</div>
            <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-left text-slate-500 uppercase">
                    <tr><th class="px-3 py-2">Date</th><th class="px-3 py-2">Debit Note</th><th class="px-3 py-2 text-right">Value</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($returns as $ret)
                        <tr>
                            <td class="px-3 py-2 font-mono">{{ $ret->return_date->format('d-m-Y') }}</td>
                            <td class="px-3 py-2 font-mono">{{ $ret->debit_note_no }}</td>
                            <td class="px-3 py-2 text-right font-mono font-semibold text-amber-700">₹{{ number_format($ret->grand_total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-3 py-6 text-center text-slate-400">No debit notes issued.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>
@endsection