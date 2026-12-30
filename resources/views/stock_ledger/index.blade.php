@extends('layouts.app')

@section('title', 'Stock Ledger & Damage Adjustments')

@section('content')
<div class="p-6 space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-slate-900">Stock Ledger &amp; Damage Adjustments</h1>
        <p class="text-sm text-slate-500">Log warehouse breakage, internal usage, or physical audit corrections with full audit traceability.</p>
    </div>

    @if(session('success'))
        <div class="px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm space-y-1">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <!-- Quick Adjustment Form (Owner Only) -->
    @can('is-owner')
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide mb-4">Quick Damage / Audit Adjustment</h2>
        <form method="POST" action="{{ route('stock-ledger.adjust') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            @csrf

            <div class="md:col-span-4">
                <label class="block text-xs font-medium text-slate-600 mb-1">Product *</label>
                <select name="product_id" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                    <option value="">-- Select Product --</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" {{ old('product_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->name }} ({{ number_format($p->current_stock, 3) }} {{ $p->base_unit }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-slate-600 mb-1">Adjustment Type *</label>
                <select name="adjustment_type" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                    <option value="damage">Warehouse Damage / Breakage (-)</option>
                    <option value="internal_use">Internal Use (-)</option>
                    <option value="audit_add">Physical Audit Correction (+)</option>
                    <option value="audit_deduct">Physical Audit Correction (-)</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Quantity *</label>
                <input type="number" step="0.001" min="0.001" name="quantity" value="{{ old('quantity') }}" required
                       placeholder="0.000"
                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
            </div>

            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-slate-600 mb-1">Notes / Reason *</label>
                <input type="text" name="notes" value="{{ old('notes') }}" required
                       placeholder="e.g. Cracked pipe during unloading"
                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
            </div>

            <div class="md:col-span-12 flex justify-end pt-1">
                <button type="submit"
                        class="px-5 py-2 rounded-lg bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition">
                    Record Adjustment
                </button>
            </div>
        </form>
    </div>
    @endcan

    <!-- Filters -->
    <form method="GET" action="{{ route('stock-ledger.index') }}"
          class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-medium text-slate-600 mb-1">Search Product / Notes</label>
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Product name, SKU, or notes..."
                   class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Movement Type</label>
            <select name="type" class="border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                <option value="">All Types</option>
                <option value="purchase" {{ request('type') === 'purchase' ? 'selected' : '' }}>Purchase</option>
                <option value="sale" {{ request('type') === 'sale' ? 'selected' : '' }}>Sale</option>
                <option value="sale_return" {{ request('type') === 'sale_return' ? 'selected' : '' }}>Sale Return</option>
                <option value="purchase_return" {{ request('type') === 'purchase_return' ? 'selected' : '' }}>Purchase Return</option>
                <option value="adjustment" {{ request('type') === 'adjustment' ? 'selected' : '' }}>Damage / Adjustment</option>
            </select>
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
            Filter
        </button>
        @if(request()->hasAny(['search', 'type', 'product_id']))
            <a href="{{ route('stock-ledger.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-slate-600 text-sm hover:bg-slate-50">
                Reset
            </a>
        @endif
    </form>

    <!-- Audit Ledger Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Date / Time</th>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Movement Type</th>
                        <th class="px-4 py-3">Reference</th>
                        <th class="px-4 py-3 text-right">In (+)</th>
                        <th class="px-4 py-3 text-right">Out (-)</th>
                        <th class="px-4 py-3 text-right">Balance After</th>
                        <th class="px-4 py-3">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($movements as $m)
                        @php
                            $badge = match($m->type) {
                                'purchase'        => ['Purchase', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                'sale'            => ['Sale', 'bg-sky-50 text-sky-700 border-sky-200'],
                                'sale_return'     => ['Sale Return', 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                                'purchase_return' => ['Purchase Return', 'bg-amber-50 text-amber-800 border-amber-200'],
                                default           => ['Damage / Adjustment', 'bg-rose-50 text-rose-700 border-rose-200'],
                            };
                            $delta = (float) $m->quantity_change;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono text-xs text-slate-600 whitespace-nowrap">
                                {{ $m->created_at?->format('d-m-Y H:i') }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $m->product?->name ?? 'Deleted Product' }}</div>
                                <div class="text-[11px] font-mono text-slate-400">{{ $m->product?->sku }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-block px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $badge[1] }}">
                                    {{ $badge[0] }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">
                                @if($m->reference_type === \App\Models\Invoice::class && $m->reference_id)
                                    <a href="{{ route('print.show', ['invoice' => $m->reference_id, 'format' => 'a4']) }}" target="_blank" class="text-indigo-600 hover:underline">
                                        INV #{{ $m->reference_id }}
                                    </a>
                                @elseif($m->reference_type === \App\Models\CreditNote::class && $m->reference_id)
                                    @can('manage-credit-notes')
                                        <a href="{{ route('credit-notes.print', $m->reference_id) }}" target="_blank" class="text-rose-600 hover:underline">
                                            CN #{{ $m->reference_id }}
                                        </a>
                                    @else
                                        <span class="text-slate-600">CN #{{ $m->reference_id }}</span>
                                    @endcan
                                @elseif($m->reference_type === \App\Models\Purchase::class && $m->reference_id)
                                    @can('manage-purchases')
                                        <a href="{{ route('purchases.show', $m->reference_id) }}" class="text-emerald-700 hover:underline">
                                            PUR #{{ $m->reference_id }}
                                        </a>
                                    @else
                                        <span class="text-slate-600">PUR #{{ $m->reference_id }}</span>
                                    @endcan
                                @elseif($m->reference_type === \App\Models\PurchaseReturn::class && $m->reference_id)
                                    <span class="text-amber-700">DN #{{ $m->reference_id }}</span>
                                @else
                                    <span class="text-slate-400">Manual</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-emerald-700 font-semibold">
                                {{ $delta > 0 ? '+' . number_format($delta, 3) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-rose-600 font-semibold">
                                {{ $delta < 0 ? number_format($delta, 3) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">
                                {{ number_format($m->balance_after, 3) }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600 max-w-xs">
                                {{ $m->notes }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-400">
                                No stock movements found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">
            {{ $movements->links() }}
        </div>
    </div>
</div>
@endsection