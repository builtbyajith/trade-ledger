@extends('layouts.app')

@section('title', 'GST Reports & Exports')

@section('content')
@php
    $outputCgst = (float) $gstr1->sum('cgst');
    $outputSgst = (float) $gstr1->sum('sgst');
    $outputIgst = (float) $gstr1->sum('igst');
    $totalOutputTax = $outputCgst + $outputSgst + $outputIgst;

    $inputCgst = (float) $gstr2b->sum('cgst_itc');
    $inputSgst = (float) $gstr2b->sum('sgst_itc');
    $inputIgst = (float) $gstr2b->sum('igst_itc');
    $totalItc = $inputCgst + $inputSgst + $inputIgst;

    $netTaxPayable = round($totalOutputTax - $totalItc, 2);
@endphp

<div x-data="{ tab: 'gstr1' }" class="p-6 space-y-6">

    <!-- Header & Date Filter -->
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">GST Reports & CA Exports</h1>
            <p class="text-sm text-slate-500">Review GSTR-1 Sales (with Credit Notes) and GSTR-2B Purchase ITC Register, or export CSVs for filing.</p>
        </div>

        <form action="{{ route('reports.index') }}" method="GET" class="flex flex-wrap items-end gap-2 bg-white p-3 rounded-xl shadow-sm border border-slate-200">
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-0.5">From Date</label>
                <input type="date" name="from" value="{{ $fromDate }}"
                    class="border border-slate-300 rounded-lg px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-0.5">To Date</label>
                <input type="date" name="to" value="{{ $toDate }}"
                    class="border border-slate-300 rounded-lg px-3 py-1.5 text-sm">
            </div>
            <button type="submit"
                class="px-4 py-1.5 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                Apply Filter
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
            <div class="text-xs font-medium text-slate-500 uppercase">Output Tax (GSTR-1)</div>
            <div class="mt-1 text-2xl font-bold font-mono text-slate-900">₹{{ number_format($totalOutputTax, 2) }}</div>
            <div class="mt-1 text-[11px] text-slate-500 font-mono">
                C: ₹{{ number_format($outputCgst, 2) }} | S: ₹{{ number_format($outputSgst, 2) }} | I: ₹{{ number_format($outputIgst, 2) }}
            </div>
        </div>

        <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
            <div class="text-xs font-medium text-slate-500 uppercase">Input Tax Credit (GSTR-2B)</div>
            <div class="mt-1 text-2xl font-bold font-mono text-emerald-700">₹{{ number_format($totalItc, 2) }}</div>
            <div class="mt-1 text-[11px] text-slate-500 font-mono">
                C: ₹{{ number_format($inputCgst, 2) }} | S: ₹{{ number_format($inputSgst, 2) }} | I: ₹{{ number_format($inputIgst, 2) }}
            </div>
        </div>

        <div class="rounded-xl p-4 shadow-sm border {{ $netTaxPayable > 0 ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50 border-emerald-200' }}">
            <div class="text-xs font-medium uppercase {{ $netTaxPayable > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                Net GST {{ $netTaxPayable >= 0 ? 'Payable' : 'Credit Carry-Forward' }}
            </div>
            <div class="mt-1 text-2xl font-bold font-mono {{ $netTaxPayable > 0 ? 'text-amber-800' : 'text-emerald-800' }}">
                ₹{{ number_format(abs($netTaxPayable), 2) }}
            </div>
        </div>

        <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 flex flex-col justify-center gap-2">
            <a href="{{ route('reports.gstr1.csv', ['from' => $fromDate, 'to' => $toDate]) }}"
                class="w-full text-center px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">
                Download GSTR-1 CSV
            </a>
            <a href="{{ route('reports.gstr2b.csv', ['from' => $fromDate, 'to' => $toDate]) }}"
                class="w-full text-center px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                Download GSTR-2B ITC CSV
            </a>
        </div>
    </div>

    <!-- Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 overflow-x-auto">
        <button type="button" @click="tab = 'gstr1'"
            :class="tab === 'gstr1' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-700'"
            class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px whitespace-nowrap">
            GSTR-1 Sales &amp; Credit Notes ({{ $gstr1->count() }})
        </button>
        <button type="button" @click="tab = 'gstr2b'"
            :class="tab === 'gstr2b' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-700'"
            class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px whitespace-nowrap">
            GSTR-2B Purchase ITC ({{ $gstr2b->count() }})
        </button>
    </div>

    <!-- GSTR-1 Table -->
    <div x-show="tab === 'gstr1'" class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Buyer GSTIN</th>
                        <th class="px-4 py-3">Buyer Name</th>
                        <th class="px-4 py-3">POS</th>
                        <th class="px-4 py-3">Doc No</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3 text-right">Taxable</th>
                        <th class="px-4 py-3 text-right">CGST</th>
                        <th class="px-4 py-3 text-right">SGST</th>
                        <th class="px-4 py-3 text-right">IGST</th>
                        <th class="px-4 py-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($gstr1 as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-2.5">
                                @php
                                    $badge = match($row['doc_type']) {
                                        'B2B' => 'bg-indigo-50 text-indigo-700',
                                        'CDNR', 'CDNUR', 'CREDIT_NOTE' => 'bg-rose-50 text-rose-700',
                                        default => 'bg-slate-100 text-slate-700',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $badge }}">
                                    {{ $row['doc_type'] }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $row['buyer_gstin'] }}</td>
                            <td class="px-4 py-2.5">{{ $row['buyer_name'] }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $row['place_of_supply'] }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs font-medium">{{ $row['doc_no'] }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-600">{{ $row['doc_date'] }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs">{{ number_format($row['taxable_value'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs">{{ number_format($row['cgst'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs">{{ number_format($row['sgst'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs">{{ number_format($row['igst'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs font-semibold">{{ number_format($row['invoice_value'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-10 text-center text-slate-400">
                                No GSTR-1 sales or credit notes found between {{ $fromDate }} and {{ $toDate }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($gstr1->isNotEmpty())
                    <tfoot class="bg-slate-50 border-t border-slate-200 font-semibold text-xs font-mono">
                        <tr>
                            <td colspan="6" class="px-4 py-3 text-right font-sans uppercase text-slate-500">Totals</td>
                            <td class="px-4 py-3 text-right">{{ number_format($gstr1->sum('taxable_value'), 2) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($outputCgst, 2) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($outputSgst, 2) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($outputIgst, 2) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($gstr1->sum('invoice_value'), 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <!-- GSTR-2B Table -->
    <div x-show="tab === 'gstr2b'" x-cloak class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Supplier GSTIN</th>
                        <th class="px-4 py-3">Supplier Name</th>
                        <th class="px-4 py-3">State</th>
                        <th class="px-4 py-3">Doc No</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3 text-right">Taxable</th>
                        <th class="px-4 py-3 text-right">CGST ITC</th>
                        <th class="px-4 py-3 text-right">SGST ITC</th>
                        <th class="px-4 py-3 text-right">IGST ITC</th>
                        <th class="px-4 py-3 text-right">Total ITC</th>
                        <th class="px-4 py-3 text-right">Grand Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($gstr2b as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ ($row['doc_type'] ?? 'PURCHASE') === 'DEBIT_NOTE' ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $row['doc_type'] ?? 'PURCHASE' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $row['supplier_gstin'] }}</td>
                            <td class="px-4 py-2.5">{{ $row['supplier_name'] }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $row['state_code'] }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs font-medium">{{ $row['invoice_no'] }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-600">{{ $row['invoice_date'] }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs">{{ number_format($row['taxable_value'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs text-emerald-700">{{ number_format($row['cgst_itc'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs text-emerald-700">{{ number_format($row['sgst_itc'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs text-emerald-700">{{ number_format($row['igst_itc'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs font-semibold text-emerald-800">{{ number_format($row['total_itc'], 2) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs font-semibold">{{ number_format($row['grand_total'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-4 py-10 text-center text-slate-400">
                                No purchase invoices or debit notes found between {{ $fromDate }} and {{ $toDate }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($gstr2b->isNotEmpty())
                    <tfoot class="bg-slate-50 border-t border-slate-200 font-semibold text-xs font-mono">
                        <tr>
                            <td colspan="6" class="px-4 py-3 text-right font-sans uppercase text-slate-500">Totals</td>
                            <td class="px-4 py-3 text-right">{{ number_format($gstr2b->sum('taxable_value'), 2) }}</td>
                            <td class="px-4 py-3 text-right text-emerald-700">{{ number_format($inputCgst, 2) }}</td>
                            <td class="px-4 py-3 text-right text-emerald-700">{{ number_format($inputSgst, 2) }}</td>
                            <td class="px-4 py-3 text-right text-emerald-700">{{ number_format($inputIgst, 2) }}</td>
                            <td class="px-4 py-3 text-right text-emerald-800">{{ number_format($totalItc, 2) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format($gstr2b->sum('grand_total'), 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection