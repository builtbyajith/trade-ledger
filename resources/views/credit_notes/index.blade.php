@extends('layouts.app')

@section('title', 'Credit Notes (Sales Returns)')

@section('content')
<div class="p-6 space-y-5">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Sales, Estimates & Credit Notes</h1>
            <p class="text-sm text-slate-500">Review issued GST Credit Notes for sales returns, proportional tax reversals, and customer khata credits.</p>
        </div>
        <a href="{{ route('pos.create') }}"
           class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
            + New Billing / POS
        </a>
    </div>

    <!-- Tabs (Shared with Invoices & Estimates) -->
    <div class="flex items-center gap-2 border-b border-slate-200 overflow-x-auto">
        <a href="{{ route('invoices.index', ['tab' => 'tax_invoice']) }}"
           class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px whitespace-nowrap border-transparent text-slate-500 hover:text-slate-700">
            Tax Invoices
        </a>
        <a href="{{ route('invoices.index', ['tab' => 'estimate']) }}"
           class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px whitespace-nowrap border-transparent text-slate-500 hover:text-slate-700">
            Estimates / Challans
        </a>
        <a href="{{ route('credit-notes.index') }}"
           class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px whitespace-nowrap border-slate-900 text-slate-900 font-semibold">
            Credit Notes (Returns)
        </a>
    </div>

    <!-- Credit Notes Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Credit Note No</th>
                        <th class="px-4 py-3">Return Date</th>
                        <th class="px-4 py-3">Original Invoice</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Reason</th>
                        <th class="px-4 py-3 text-right">Taxable</th>
                        <th class="px-4 py-3 text-right">CGST</th>
                        <th class="px-4 py-3 text-right">SGST</th>
                        <th class="px-4 py-3 text-right">IGST</th>
                        <th class="px-4 py-3 text-right">Total Credit</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($creditNotes as $cn)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-rose-700">
                                {{ $cn->credit_note_no }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">
                                {{ $cn->return_date->format('d-m-Y') }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-800">
                                @if($cn->originalInvoice)
                                    <a href="{{ route('print.show', ['invoice' => $cn->originalInvoice, 'format' => 'a4']) }}"
                                       target="_blank"
                                       class="text-indigo-600 hover:underline">
                                        {{ $cn->originalInvoice->invoice_no }}
                                    </a>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($cn->customer)
                                    <a href="{{ route('customers.khata', $cn->customer) }}"
                                       class="font-medium text-slate-900 hover:text-indigo-600 hover:underline">
                                        {{ $cn->customer->name }}
                                    </a>
                                @else
                                    <span class="text-slate-600">Walk-in Customer</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500 max-w-xs truncate" title="{{ $cn->reason }}">
                                {{ $cn->reason ?: '—' }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-700">
                                ₹{{ number_format($cn->taxable_total, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-600">
                                ₹{{ number_format($cn->cgst_total, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-600">
                                ₹{{ number_format($cn->sgst_total, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-600">
                                ₹{{ number_format($cn->igst_total, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs font-semibold text-rose-700">
                                ₹{{ number_format($cn->grand_total, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('credit-notes.print', $cn) }}"
                                target="_blank"
                                class="inline-flex items-center px-2.5 py-1 rounded border border-slate-300 bg-white text-slate-700 text-xs font-medium hover:bg-slate-100 transition">
                                    Print A4
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-10 text-center text-slate-400">
                                No credit notes (sales returns) have been issued yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100">
            {{ $creditNotes->links() }}
        </div>
    </div>
</div>
@endsection