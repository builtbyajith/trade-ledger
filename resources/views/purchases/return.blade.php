@extends('layouts.app')

@section('title', 'Return Damaged Stock to Vendor')

@section('content')
<div class="p-4 sm:p-6 max-w-5xl mx-auto space-y-5">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Return Damaged Goods to Vendor (Debit Note)</h1>
            <p class="text-sm text-slate-500">Purchase #{{ $purchase->id }} · {{ $purchase->supplier_name ?? 'Supplier' }}</p>
        </div>
        <a href="{{ route('purchases.show', $purchase) }}"
           class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm hover:bg-slate-50">
            &larr; Back to Purchase
        </a>
    </div>

    @if($errors->any())
        <div class="px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm space-y-1">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if($allFullyReturned)
        <div class="px-4 py-3 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 text-sm font-medium">
            All accepted items on this purchase have already been returned.
        </div>
    @endif

    <form method="POST" action="{{ route('purchases.return.store', $purchase) }}" class="space-y-4">
        @csrf

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Return Date *</label>
                <input type="date" name="return_date" value="{{ old('return_date', now()->format('Y-m-d')) }}" required
                       @disabled($allFullyReturned)
                       class="w-full border border-slate-300 rounded-lg px-3 py-1.5 text-sm font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Reason for Return</label>
                <input type="text" name="reason" value="{{ old('reason') }}"
                       placeholder="Transit damage, defective lot..."
                       @disabled($allFullyReturned)
                       class="w-full border border-slate-300 rounded-lg px-3 py-1.5 text-sm">
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3 text-right">Accepted Qty</th>
                        <th class="px-4 py-3 text-right">Already Returned</th>
                        <th class="px-4 py-3 text-right">Returnable</th>
                        <th class="px-4 py-3 text-right">Cost (₹)</th>
                        <th class="px-4 py-3 text-right w-36">Return Qty</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($purchase->items as $idx => $item)
                        @php $isDone = (float) $item->returnable_qty <= 0; @endphp
                        <tr class="{{ $isDone ? 'bg-slate-50 text-slate-400' : '' }}">
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $item->product?->name }}</div>
                                <input type="hidden" name="items[{{ $idx }}][purchase_item_id]" value="{{ $item->id }}">
                            </td>
                            @php
                                $hasDamageSplit = (float) ($item->damaged_qty ?? 0) > 0 || (float) ($item->accepted_qty ?? 0) > 0;
                                $acceptedDisplay = $hasDamageSplit ? (float) $item->accepted_qty : (float) $item->quantity;
                            @endphp
                            <td class="px-4 py-3 text-right font-mono">{{ number_format($acceptedDisplay, 3) }}</td>
                            <td class="px-4 py-3 text-right font-mono">{{ number_format($item->already_returned_qty, 3) }}</td>
                            <td class="px-4 py-3 text-right font-mono font-semibold">{{ number_format($item->returnable_qty, 3) }}</td>
                            <td class="px-4 py-3 text-right font-mono">₹{{ number_format($item->unit_cost ?? $item->unit_price ?? 0, 2) }}</td>
                            <td class="px-4 py-3 text-right">
                                @if($isDone)
                                    <input type="hidden" name="items[{{ $idx }}][return_qty]" value="0">
                                    <span class="text-xs font-semibold">Returned</span>
                                @else
                                    <input type="number" step="0.001" min="0" max="{{ $item->returnable_qty }}"
                                           name="items[{{ $idx }}][return_qty]" value="{{ old("items.{$idx}.return_qty", 0) }}"
                                           class="w-28 border border-slate-300 rounded-lg px-2.5 py-1.5 text-right font-mono text-sm">
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <button type="submit" @disabled($allFullyReturned)
                    class="px-5 py-2 rounded-lg bg-amber-600 text-white text-sm font-bold hover:bg-amber-700 disabled:opacity-50">
                Issue Debit Note &amp; Deduct Stock
            </button>
        </div>
    </form>
</div>
@endsection