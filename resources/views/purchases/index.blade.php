@extends('layouts.app')

@section('title', 'Purchases (GSTR-2B ITC)')

@section('content')
<div class="p-4 sm:p-6 space-y-5">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Purchases (GSTR-2B ITC Register)</h1>
            <p class="text-sm text-slate-500">Supplier tax invoices recorded for stock-in and Input Tax Credit (ITC) claiming.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('reports.index') }}"
               class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-50">
                Export GSTR-2B CSV
            </a>
            <a href="{{ route('purchases.create') }}"
               class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                + New Purchase Entry
            </a>
        </div>
    </div>

    <!-- Purchases Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Invoice Date</th>
                        <th class="px-4 py-3">Supplier Invoice No</th>
                        <th class="px-4 py-3">Supplier Name</th>
                        <th class="px-4 py-3">GSTIN / State</th>
                        <th class="px-4 py-3 text-center">Items</th>
                        <th class="px-4 py-3 text-right">Taxable</th>
                        <th class="px-4 py-3 text-right">Total ITC</th>
                        <th class="px-4 py-3 text-right">Grand Total</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($purchases as $purchase)
                        @php
                            $totalItc = (float) $purchase->cgst_amount + (float) $purchase->sgst_amount + (float) $purchase->igst_amount;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">
                                {{ $purchase->invoice_date->format('d-m-Y') }}
                            </td>

                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-900">
                                {{ $purchase->supplier_invoice_no }}
                            </td>

                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $purchase->supplier_name }}
                            </td>

                            <td class="px-4 py-3">
                                @if($purchase->supplier_gstin)
                                    <div class="font-mono text-xs text-slate-800">{{ $purchase->supplier_gstin }}</div>
                                @else
                                    <div class="text-xs text-slate-400">Unregistered</div>
                                @endif
                                <div class="text-[11px] text-slate-500">State: {{ $purchase->supplier_state_code }}</div>
                            </td>

                            <td class="px-4 py-3 text-center font-mono text-xs">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                                    {{ $purchase->items_count }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-700">
                                ₹{{ number_format($purchase->taxable_amount, 2) }}
                            </td>

                            <td class="px-4 py-3 text-right font-mono text-xs text-emerald-700 font-medium">
                                ₹{{ number_format($totalItc, 2) }}
                            </td>

                            <td class="px-4 py-3 text-right font-mono text-xs font-semibold text-slate-900">
                                ₹{{ number_format($purchase->grand_total, 2) }}
                            </td>

                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('purchases.show', $purchase) }}"
                                   class="px-2.5 py-1 text-xs rounded border border-indigo-200 bg-indigo-50 text-indigo-700 font-medium hover:bg-indigo-100">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-slate-400">
                                No purchases recorded yet. Click <strong>+ New Purchase Entry</strong> to add stock and ITC.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100">
            {{ $purchases->links() }}
        </div>
    </div>
</div>
@endsection