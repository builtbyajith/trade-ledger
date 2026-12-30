@extends('layouts.app')

@section('title', 'Purchase — ' . $purchase->supplier_invoice_no)

@section('content')
@php
    $totalItc = (float) $purchase->cgst_amount + (float) $purchase->sgst_amount + (float) $purchase->igst_amount;
    $labelSeed = $purchase->items->map(fn ($item) => [
        'product_id' => $item->product_id,
        'name' => $item->product?->name ?? 'Product #' . $item->product_id,
        'sku' => $item->product?->barcode ?: ($item->product?->sku ?? ''),
        'qty' => max(1, (int) round((float) $item->base_qty_added)),
    ])->values();
@endphp

<div x-data="{ labelModalOpen: false, labelRows: @js($labelSeed) }" class="p-6 space-y-6 max-w-6xl">

    <!-- Header -->
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('purchases.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; Back to Purchases</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">
                Purchase Invoice: <span class="font-mono">{{ $purchase->supplier_invoice_no }}</span>
            </h1>
            <p class="text-sm text-slate-500">
                {{ $purchase->supplier_name }} · FY {{ $purchase->fy_year }} · Dated {{ $purchase->invoice_date->format('d M Y') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="labelModalOpen = true"
                    class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 whitespace-nowrap">
                Print Barcode Labels
            </button>
            <button type="button" onclick="window.print()"
                    class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-50 whitespace-nowrap">
                Print Page
            </button>
            @can('manage-purchases')
                <a href="{{ route('purchases.return.create', $purchase) }}"
                   class="px-4 py-2 rounded-lg bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700 whitespace-nowrap">
                    Return Damaged to Vendor
                </a>
            @endcan
        </div>
    </div>

    <!-- Supplier & ITC Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 space-y-1 text-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Supplier Details</div>
            <div class="font-semibold text-slate-900">{{ $purchase->supplier_name }}</div>
            <div class="font-mono text-xs text-slate-600">
                GSTIN: {{ $purchase->supplier_gstin ?: 'Unregistered' }}
            </div>
            <div class="text-xs text-slate-500">State Code: {{ $purchase->supplier_state_code }}</div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 space-y-1 text-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Input Tax Credit (ITC)</div>
            <div class="text-2xl font-bold font-mono text-emerald-700">₹{{ number_format($totalItc, 2) }}</div>
            <div class="text-xs font-mono text-slate-500">
                CGST: ₹{{ number_format($purchase->cgst_amount, 2) }} ·
                SGST: ₹{{ number_format($purchase->sgst_amount, 2) }} ·
                IGST: ₹{{ number_format($purchase->igst_amount, 2) }}
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 space-y-1 text-sm">
            <div class="text-xs font-medium text-slate-500 uppercase">Invoice Total</div>
            <div class="text-2xl font-bold font-mono text-slate-900">₹{{ number_format($purchase->grand_total, 2) }}</div>
            <div class="text-xs font-mono text-slate-500">
                Taxable: ₹{{ number_format($purchase->taxable_amount, 2) }} ·
                Round Off: ₹{{ number_format($purchase->round_off, 2) }}
            </div>
        </div>
    </div>

    <!-- Line Items Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100">
            <h2 class="font-semibold text-slate-800">Received Stock Items</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Product / SKU</th>
                        <th class="px-4 py-3">Qty & Unit</th>
                        <th class="px-4 py-3 text-right">Damaged</th>
                        <th class="px-4 py-3">Base Stock Added</th>
                        <th class="px-4 py-3 text-right">Unit Cost</th>
                        <th class="px-4 py-3 text-right">GST %</th>
                        <th class="px-4 py-3 text-right">Taxable</th>
                        <th class="px-4 py-3 text-right">CGST</th>
                        <th class="px-4 py-3 text-right">SGST</th>
                        <th class="px-4 py-3 text-right">IGST</th>
                        <th class="px-4 py-3 text-right">Line Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($purchase->items as $idx => $item)
                        <tr>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $idx + 1 }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $item->product?->name ?? 'Deleted Product' }}</div>
                                @if($item->product?->sku)
                                    <div class="text-[11px] font-mono text-slate-500">{{ $item->product->sku }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">
                                {{ number_format($item->quantity, 3) }} {{ $item->unit_used }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs {{ (float) ($item->damaged_qty ?? 0) > 0 ? 'text-rose-600 font-semibold' : 'text-slate-400' }}">
                                {{ (float) ($item->damaged_qty ?? 0) > 0 ? number_format($item->damaged_qty, 3) . ' ' . $item->unit_used : '—' }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-emerald-700">
                                +{{ number_format($item->base_qty_added, 3) }} {{ $item->product?->base_unit ?? '' }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs">
                                ₹{{ number_format($item->unit_cost, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs">
                                {{ number_format($item->gst_rate, 0) }}%
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs">
                                ₹{{ number_format($item->taxable_amount, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-600">
                                ₹{{ number_format($item->cgst_amount, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-600">
                                ₹{{ number_format($item->sgst_amount, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-600">
                                ₹{{ number_format($item->igst_amount, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs font-semibold text-slate-900">
                                ₹{{ number_format($item->line_total, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($purchase->returns->isNotEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-amber-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-amber-100 bg-amber-50/50">
                <h2 class="font-semibold text-amber-900">Issued Debit Notes (Vendor Damage Returns)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                        <tr>
                            <th class="px-4 py-2.5">Debit Note No</th>
                            <th class="px-4 py-2.5">Date</th>
                            <th class="px-4 py-2.5">Reason</th>
                            <th class="px-4 py-2.5 text-right">Taxable</th>
                            <th class="px-4 py-2.5 text-right">Tax Reversed</th>
                            <th class="px-4 py-2.5 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($purchase->returns as $ret)
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-xs font-semibold text-amber-800">{{ $ret->debit_note_no }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs">{{ $ret->return_date->format('d-m-Y') }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-600">{{ $ret->reason ?: '—' }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs">₹{{ number_format($ret->taxable_total, 2) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs">₹{{ number_format((float) $ret->cgst_total + (float) $ret->sgst_total + (float) $ret->igst_total, 2) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-xs font-semibold text-amber-800">₹{{ number_format($ret->grand_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if($purchase->notes)
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 text-sm">
            <div class="text-xs font-medium text-slate-500 uppercase mb-1">Notes / Transport Ref</div>
            <div class="text-slate-700">{{ $purchase->notes }}</div>
        </div>
    @endif

    <!-- Print Barcode Labels Modal -->
    <div x-show="labelModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 print:hidden">
        <div @click.outside="labelModalOpen = false"
             class="bg-white rounded-xl shadow-xl w-full max-w-lg p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">Print Barcode Labels</h3>
                <button type="button" @click="labelModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
            </div>

            <form action="{{ route('labels.print') }}" method="POST" target="_blank" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Label Paper / Printer Format</label>
                    <select name="format" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                        <option value="thermal_50x25">Thermal Label 50×25mm (1-up)</option>
                        <option value="thermal_38x25_2up">Thermal Label 38×25mm (2-up)</option>
                        <option value="a4_sticker_sheet">A4 Sticker Sheet (4 columns)</option>
                    </select>
                </div>

                <div class="max-h-64 overflow-y-auto border border-slate-200 rounded-lg divide-y">
                    <template x-for="(item, idx) in labelRows" :key="idx">
                        <div class="px-3 py-2 flex items-center justify-between gap-3 text-sm">
                            <div class="min-w-0">
                                <div class="font-medium truncate" x-text="item.name"></div>
                                <div class="text-[11px] font-mono text-slate-500" x-text="item.sku"></div>
                                <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.product_id">
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="text-xs text-slate-500">Qty:</span>
                                <input type="number" min="1" :name="`items[${idx}][qty]`" x-model.number="item.qty"
                                       class="border border-slate-300 rounded px-2 py-1 w-20 text-right font-mono text-xs">
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" @click="labelModalOpen = false"
                            class="px-4 py-2 text-sm rounded-lg border border-slate-300 hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 text-sm rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700">
                        Generate & Print Labels
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection