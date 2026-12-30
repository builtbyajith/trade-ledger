@extends('layouts.app')

@section('title', 'Khata Statement — ' . $statement['customer']->name)

@section('content')
@php
    $customer = $statement['customer'];
    $rows = $statement['rows'];
    $closing = (float) $statement['closing_balance'];
@endphp

<div x-data="khataApp({{ $closing > 0 ? $closing : 0 }})" class="p-6 space-y-5">

    <!-- Header -->
    <div class="flex flex-wrap items-start justify-between gap-4 print:hidden">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('customers.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; Customers</a>
            </div>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $customer->name }}</h1>
            <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                @if($customer->phone)
                    <span>Ph: <span class="font-mono">{{ $customer->phone }}</span></span>
                @endif
                @if($customer->gstin)
                    <span>GSTIN: <span class="font-mono font-semibold">{{ $customer->gstin }}</span></span>
                @endif
                <span>State: {{ $customer->state_name }} ({{ $customer->state_code }})</span>
                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 capitalize font-medium">
                    {{ $customer->customer_type }}
                </span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('customers.khata.print', $customer) }}"
                target="_blank"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-50">
                    Print Statement
            </a>
            <button type="button" @click="paymentModalOpen = true"
                class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                + Record Payment
            </button>
        </div>
    </div>

    <!-- Print-Only Header -->
    <div class="hidden print:block border-b border-slate-300 pb-3 mb-4">
        <h1 class="text-xl font-bold">Customer Khata Statement</h1>
        <div class="text-sm mt-1">
            <strong>{{ $customer->name }}</strong>
            @if($customer->phone) | Ph: {{ $customer->phone }} @endif
            @if($customer->gstin) | GSTIN: {{ $customer->gstin }} @endif
        </div>
        <div class="text-xs text-slate-500">Generated on {{ now()->format('d-m-Y H:i') }}</div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
            <div class="text-xs font-medium text-slate-500 uppercase">Total Billed (Debits)</div>
            <div class="mt-1 text-2xl font-bold font-mono text-slate-900">
                ₹{{ number_format($statement['total_debit'], 2) }}
            </div>
        </div>

        <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
            <div class="text-xs font-medium text-slate-500 uppercase">Total Received / Returns (Credits)</div>
            <div class="mt-1 text-2xl font-bold font-mono text-emerald-700">
                ₹{{ number_format($statement['total_credit'], 2) }}
            </div>
        </div>

        <div class="rounded-xl p-4 shadow-sm border {{ $closing > 0 ? 'bg-rose-50 border-rose-200' : 'bg-emerald-50 border-emerald-200' }}">
            <div class="text-xs font-medium uppercase {{ $closing > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                Closing Balance
                @if($closing > 0)
                    (Due)
                @elseif($closing < 0)
                    (Advance)
                @else
                    (Settled)
                @endif
            </div>
            <div class="mt-1 text-2xl font-bold font-mono {{ $closing > 0 ? 'text-rose-800' : 'text-emerald-800' }}">
                ₹{{ number_format(abs($closing), 2) }}
            </div>
        </div>
    </div>

    @if((float) $customer->credit_limit > 0 && $closing > (float) $customer->credit_limit)
        <div class="px-4 py-3 rounded-lg bg-amber-50 border border-amber-300 text-amber-800 text-sm">
            Credit limit alert: Outstanding balance (₹{{ number_format($closing, 2) }}) exceeds configured limit of ₹{{ number_format($customer->credit_limit, 2) }}.
        </div>
    @endif

    <!-- Chronological Ledger Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-semibold text-slate-800">Chronological Ledger</h2>
            <span class="text-xs text-slate-500">{{ $rows->count() }} entries</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Reference</th>
                        <th class="px-4 py-3 text-right">Debit (₹)</th>
                        <th class="px-4 py-3 text-right">Credit (₹)</th>
                        <th class="px-4 py-3 text-right">Running Balance (₹)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">
                                {{ \Carbon\Carbon::parse($row['date'])->format('d-m-Y') }}
                            </td>
                            <td class="px-4 py-3">
                                @php
                                    $isDebit = $row['debit'] > 0;
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $isDebit ? 'bg-slate-100 text-slate-700' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $row['type'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-800">
                                {{ $row['reference'] }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono {{ $row['debit'] > 0 ? 'text-slate-900 font-medium' : 'text-slate-300' }}">
                                {{ $row['debit'] > 0 ? number_format($row['debit'], 2) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono {{ $row['credit'] > 0 ? 'text-emerald-700 font-medium' : 'text-slate-300' }}">
                                {{ $row['credit'] > 0 ? number_format($row['credit'], 2) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold {{ $row['running_balance'] > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ number_format(abs($row['running_balance']), 2) }}
                                <span class="text-[10px] font-sans font-normal text-slate-500 ml-0.5">
                                    {{ $row['running_balance'] > 0 ? 'Dr' : ($row['running_balance'] < 0 ? 'Cr' : '') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-400">
                                No invoices, estimates, payments, or credit notes recorded for this customer yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot class="bg-slate-50 border-t border-slate-200 font-semibold">
                        <tr>
                            <td colspan="3" class="px-4 py-3 text-right text-xs uppercase text-slate-500">Totals / Closing</td>
                            <td class="px-4 py-3 text-right font-mono text-slate-900">
                                {{ number_format($statement['total_debit'], 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-emerald-700">
                                {{ number_format($statement['total_credit'], 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono {{ $closing > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ number_format(abs($closing), 2) }}
                                <span class="text-[10px] font-sans font-normal text-slate-500 ml-0.5">
                                    {{ $closing > 0 ? 'Dr' : ($closing < 0 ? 'Cr' : '') }}
                                </span>
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <!-- Record Partial / Lump-Sum Payment Modal -->
    <div x-show="paymentModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 print:hidden">
        <div @click.outside="paymentModalOpen = false"
             class="bg-white rounded-xl shadow-xl w-full max-w-md p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">Record Customer Payment</h3>
                <button type="button" @click="paymentModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
            </div>

            <p class="text-xs text-slate-500">
                Lump-sum receipts are automatically allocated across the customer's oldest unpaid or partial bills (FIFO).
            </p>

            <form action="{{ route('payments.store') }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="customer_id" value="{{ $customer->id }}">

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Amount Received (₹) *</label>
                    <input type="number" step="0.01" min="0.01" name="amount" x-model="amount" required
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 font-mono text-sm">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Payment Mode *</label>
                        <select name="payment_mode" required
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                            <option value="Cash">Cash</option>
                            <option value="UPI">UPI</option>
                            <option value="NEFT/RTGS">NEFT/RTGS</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Payment Date *</label>
                        <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Reference No (UPI / Cheque / UTR)</label>
                    <input type="text" name="reference_no" placeholder="Optional reference number"
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" rows="2" placeholder="Optional remark..."
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="paymentModalOpen = false"
                        class="px-4 py-2 text-sm rounded-lg border border-slate-300 hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-4 py-2 text-sm rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700">
                        Save Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function khataApp(defaultAmount) {
    return {
        paymentModalOpen: false,
        amount: defaultAmount > 0 ? Number(defaultAmount).toFixed(2) : '',
    }
}
</script>
@endsection