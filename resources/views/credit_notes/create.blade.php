@extends('layouts.app')

@section('title', 'Issue Credit Note / Sales Return')

@section('content')
<div class="p-4 sm:p-6 max-w-5xl mx-auto space-y-5">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Issue Credit Note (Sales Return)</h1>
            <p class="text-sm text-slate-500">Select the original Tax Invoice and enter quantities being returned. GST is reversed proportionally and stock is restored.</p>
        </div>
        <a href="{{ route('credit-notes.index') }}"
           class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm hover:bg-slate-50">
            &larr; Back to Credit Notes
        </a>
    </div>

    <!-- Step 1: Select Original Invoice -->
    <form method="GET" action="{{ route('credit-notes.create') }}"
          class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[260px]">
            <label class="block text-xs font-medium text-slate-600 mb-1">Original Tax Invoice *</label>
            <select name="invoice_id" required
                    class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                <option value="">-- Choose a Tax Invoice --</option>
                @foreach($taxInvoices as $inv)
                    <option value="{{ $inv->id }}" {{ $selectedInvoice && $selectedInvoice->id === $inv->id ? 'selected' : '' }}>
                        {{ $inv->invoice_no }} · {{ $inv->customer_name }} ({{ $inv->invoice_date->format('d-m-Y') }}) — ₹{{ number_format($inv->grand_total, 2) }}
                    </option>
                @endforeach
            </select>
        </div>
        <button type="submit"
                class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
            Load Items
        </button>
    </form>

    <!-- Validation Error Summary -->
    @if($errors->any())
        <div class="px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm space-y-1">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <!-- Step 2: Return Items Form -->
    @if($selectedInvoice)
        @if($allFullyReturned)
            <div class="px-4 py-3 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 text-sm font-medium">
                All items on this invoice have already been returned. No further Credit Note can be issued against {{ $selectedInvoice->invoice_no }}.
            </div>
        @endif

        <form method="POST" action="{{ route('credit-notes.store', $selectedInvoice) }}" class="space-y-4">
            @csrf

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <div class="text-xs text-slate-500">Original Invoice</div>
                    <div class="font-mono font-bold text-slate-900">{{ $selectedInvoice->invoice_no }}</div>
                    <div class="text-xs text-slate-600">{{ $selectedInvoice->customer_name }}</div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Return Date *</label>
                    <input type="date" name="return_date" value="{{ old('return_date', now()->format('Y-m-d')) }}" required
                           @disabled($allFullyReturned)
                           class="w-full border border-slate-300 rounded-lg px-3 py-1.5 text-sm font-mono disabled:bg-slate-100">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Reason for Return</label>
                    <input type="text" name="reason" value="{{ old('reason') }}"
                           placeholder="Damaged, excess qty, wrong size..."
                           @disabled($allFullyReturned)
                           class="w-full border border-slate-300 rounded-lg px-3 py-1.5 text-sm disabled:bg-slate-100">
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3">Item</th>
                                <th class="px-4 py-3 text-right">Sold Qty</th>
                                <th class="px-4 py-3 text-right">Already Returned</th>
                                <th class="px-4 py-3 text-right">Returnable Qty</th>
                                <th class="px-4 py-3 text-right">Rate (₹)</th>
                                <th class="px-4 py-3 text-right">GST%</th>
                                <th class="px-4 py-3 text-right w-40">Return Qty</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($selectedInvoice->items as $idx => $item)
                                @php
                                    $alreadyReturned = (float) ($item->already_returned_qty ?? 0);
                                    $returnableQty = (float) ($item->returnable_qty ?? 0);
                                    $isFullyReturned = $returnableQty <= 0;
                                @endphp
                                <tr class="{{ $isFullyReturned ? 'bg-slate-50/80 text-slate-400' : '' }}">
                                    <td class="px-4 py-3">
                                        <div class="font-medium {{ $isFullyReturned ? 'text-slate-500' : 'text-slate-900' }}">
                                            {{ $item->product_name }}
                                        </div>
                                        <div class="text-xs font-mono text-slate-400">
                                            HSN: {{ $item->hsn_code }} · {{ $item->unit_used }}
                                        </div>
                                        <input type="hidden" name="items[{{ $idx }}][invoice_item_id]" value="{{ $item->id }}">
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono">
                                        {{ number_format($item->quantity, 3) }} {{ $item->unit_used }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono {{ $alreadyReturned > 0 ? 'text-amber-700 font-medium' : 'text-slate-400' }}">
                                        {{ number_format($alreadyReturned, 3) }} {{ $item->unit_used }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-semibold {{ $isFullyReturned ? 'text-rose-500' : 'text-emerald-700' }}">
                                        {{ number_format($returnableQty, 3) }} {{ $item->unit_used }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono">
                                        ₹{{ number_format($item->unit_price, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono">
                                        {{ number_format($item->gst_rate, 0) }}%
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if($isFullyReturned)
                                            <input type="hidden" name="items[{{ $idx }}][return_qty]" value="0">
                                            <span class="inline-block px-2 py-1 rounded-full bg-slate-200 text-slate-600 text-xs font-semibold">
                                                Fully Returned
                                            </span>
                                        @else
                                            <input type="number" step="0.001" min="0" max="{{ $returnableQty }}"
                                                   name="items[{{ $idx }}][return_qty]"
                                                   value="{{ old("items.{$idx}.return_qty", 0) }}"
                                                   class="w-28 border border-slate-300 rounded-lg px-2.5 py-1.5 text-right font-mono text-sm text-slate-900">
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('credit-notes.index') }}"
                   class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm hover:bg-slate-50">
                    Cancel
                </a>
                <button type="submit"
                        @disabled($allFullyReturned)
                        class="px-5 py-2 rounded-lg bg-rose-600 text-white text-sm font-bold hover:bg-rose-700 disabled:opacity-50 disabled:cursor-not-allowed">
                    Issue Credit Note &amp; Restore Stock
                </button>
            </div>
        </form>
    @endif
</div>
@endsection