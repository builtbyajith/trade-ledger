@extends('layouts.app')

@section('title', 'Debit Notes (Vendor Returns)')

@section('content')
<div x-data="{ selectedPurchaseId: '' }" class="p-4 sm:p-6 space-y-5">

    <!-- Header & Quick Vendor Return Selector -->
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Debit Notes (Vendor Returns)</h1>
            <p class="text-sm text-slate-500">Track damaged goods returned to suppliers, GSTR-2B ITC reversals, and payable reductions.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 bg-white p-2 rounded-xl border border-slate-200 shadow-sm w-full sm:w-auto">
            <select x-model="selectedPurchaseId"
                    class="flex-1 sm:w-64 border border-slate-300 rounded-lg px-3 py-1.5 text-xs bg-white">
                <option value="">-- Select Purchase Bill --</option>
                @foreach($recentPurchases as $p)
                    <option value="{{ $p->id }}">
                        {{ $p->supplier_invoice_no }} · {{ $p->supplier_name }} (₹{{ number_format((float) $p->grand_total, 0) }})
                    </option>
                @endforeach
            </select>
            <button type="button"
                    :disabled="!selectedPurchaseId"
                    @click="if (selectedPurchaseId) window.location.href = '/purchases/' + selectedPurchaseId + '/return'"
                    class="px-3.5 py-1.5 rounded-lg bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 disabled:opacity-40 disabled:cursor-not-allowed whitespace-nowrap cursor-pointer">
                + New Vendor Return
            </button>
        </div>
    </div>

    <!-- Search Bar -->
    <form method="GET" action="{{ route('purchase-returns.index') }}"
          class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[220px]">
            <label class="block text-[11px] font-medium text-slate-500 mb-1">Search Debit Note / Supplier / Purchase Bill</label>
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="e.g., DN/26-27/, Finolex, 33AAACF..."
                   class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="flex items-center gap-2">
            <button type="submit"
                    class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                Search
            </button>
            @if(request('search'))
                <a href="{{ route('purchase-returns.index') }}"
                   class="px-3 py-2 rounded-lg border border-slate-300 text-slate-600 text-sm hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Debit Notes Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Debit Note No</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Supplier Name &amp; GSTIN</th>
                        <th class="px-4 py-3">Original Purchase Bill</th>
                        <th class="px-4 py-3 text-right">Returned Qty</th>
                        <th class="px-4 py-3 text-right">ITC Reversed (₹)</th>
                        <th class="px-4 py-3 text-right">Total Debit Value (₹)</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($debitNotes as $dn)
                        @php
                            $itcReversed = round((float) $dn->cgst_total + (float) $dn->sgst_total + (float) $dn->igst_total, 2);
                            $qtyTrimmed = rtrim(rtrim(number_format((float) ($dn->total_returned_qty ?? 0), 3, '.', ''), '0'), '.');
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono text-xs font-bold text-amber-800 whitespace-nowrap">
                                {{ $dn->debit_note_no }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600 whitespace-nowrap">
                                {{ $dn->return_date?->format('d-m-Y') }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $dn->supplier_name }}</div>
                                <div class="text-[11px] font-mono text-slate-500">{{ $dn->supplier_gstin ?: 'Unregistered' }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">
                                @if($dn->purchase)
                                    <a href="{{ route('purchases.show', $dn->purchase) }}"
                                       class="text-indigo-600 hover:underline font-medium">
                                        {{ $dn->purchase->supplier_invoice_no }}
                                    </a>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-700 whitespace-nowrap">
                                {{ $qtyTrimmed !== '' ? $qtyTrimmed : '0' }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-rose-600 whitespace-nowrap">
                                ₹{{ number_format($itcReversed, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs font-bold text-slate-900 whitespace-nowrap">
                                ₹{{ number_format((float) $dn->grand_total, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($dn->purchase)
                                    <a href="{{ route('purchases.show', $dn->purchase) }}"
                                       class="px-2.5 py-1 text-xs rounded border border-slate-200 text-slate-700 hover:bg-slate-100">
                                        View Bill
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-slate-400">
                                No Debit Notes (vendor damage returns) recorded yet. Use the <strong>+ New Vendor Return</strong> selector above to return damaged goods.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100">
            {{ $debitNotes->links() }}
        </div>
    </div>
</div>
@endsection
