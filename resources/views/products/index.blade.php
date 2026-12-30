@extends('layouts.app')

@section('title', 'Products & Barcodes')

@section('content')
<div x-data="productIndexApp()" class="p-6 space-y-5">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Products & Inventory</h1>
            <p class="text-sm text-slate-500">Manage PVC pipes, fittings, multi-unit conversions, stock alerts, and offline barcode labels.</p>
        </div>

        <div class="flex items-center gap-2">
            @can('is-owner')
                <a href="{{ route('products.create') }}"
                   class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                    + Add Product
                </a>
            @endcan
        </div>
    </div>

    <!-- Search & Filters -->
    <form action="{{ route('products.index') }}" method="GET"
          class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[220px]">
            <label class="block text-[11px] font-medium text-slate-500 mb-1">Search Name / SKU / Barcode / HSN</label>
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="e.g., UPVC Pipe, PVC-PIPE-1IN, 3917..."
                   class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div class="w-48">
            <label class="block text-[11px] font-medium text-slate-500 mb-1">Category</label>
            <select name="category_id" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-sm text-slate-700 cursor-pointer">
            <input type="checkbox" name="low_stock" value="1" {{ request()->boolean('low_stock') ? 'checked' : '' }}
                   class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
            <span>Low Stock Only</span>
        </label>

        <div class="flex items-center gap-2">
            <button type="submit"
                    class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                Filter
            </button>
            @if(request()->hasAny(['search', 'category_id', 'low_stock']))
                <a href="{{ route('products.index') }}"
                   class="px-3 py-2 rounded-lg border border-slate-300 text-slate-600 text-sm hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Products Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Product / SKU</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">HSN / GST</th>
                        <th class="px-4 py-3">Units</th>
                        @can('view-cost-and-profit')
                            <th class="px-4 py-3 text-right">Purchase Cost</th>
                        @endcan
                        <th class="px-4 py-3 text-right">Retail (MRP)</th>
                        <th class="px-4 py-3 text-right">Wholesale</th>
                        <th class="px-4 py-3 text-right">Stock</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $product)
                        @php
                            $isLowStock = (float) $product->current_stock <= (float) $product->low_stock_alert_qty;
                        @endphp
                        <tr class="hover:bg-slate-50/70 {{ !$product->is_active ? 'opacity-50' : '' }}">
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $product->name }}</div>
                                <div class="text-[11px] font-mono text-slate-500">
                                    SKU: {{ $product->sku }}
                                    @if($product->barcode)
                                        | BC: {{ $product->barcode }}
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-3 text-slate-600">{{ $product->category?->name ?? '—' }}</td>

                            <td class="px-4 py-3 font-mono text-xs text-slate-600">
                                {{ $product->hsn_code }} / {{ number_format($product->gst_rate, 0) }}%
                            </td>

                            <td class="px-4 py-3 text-xs text-slate-600">
                                <div>Base: <strong>{{ $product->base_unit }}</strong></div>
                                @if($product->secondary_unit)
                                    <div class="text-[11px] text-slate-500">
                                        1 {{ $product->secondary_unit }} = {{ number_format($product->conversion_factor, 3) }} {{ $product->base_unit }}
                                    </div>
                                @endif
                            </td>

                            @can('view-cost-and-profit')
                                <td class="px-4 py-3 text-right font-mono text-xs text-slate-600">
                                    ₹{{ number_format($product->purchase_price, 2) }}
                                </td>
                            @endcan

                            <td class="px-4 py-3 text-right font-mono text-xs font-semibold text-slate-900">
                                ₹{{ number_format($product->retail_price, 2) }}
                            </td>

                            <td class="px-4 py-3 text-right font-mono text-xs text-indigo-700">
                                ₹{{ number_format($product->wholesale_price, 2) }}
                            </td>

                            <td class="px-4 py-3 text-right font-mono text-xs">
                                <span class="{{ $isLowStock ? 'text-rose-600 font-bold' : 'text-emerald-700 font-semibold' }}">
                                    {{ number_format($product->current_stock, 3) }}
                                </span>
                                <span class="text-slate-500">{{ $product->base_unit }}</span>
                                @if($isLowStock)
                                    <div class="text-[10px] font-sans text-rose-600">Low (≤ {{ number_format($product->low_stock_alert_qty, 0) }})</div>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            @click="openLabelModal({{ $product->id }}, @js($product->name), @js($product->barcode ?: $product->sku), @js(number_format($product->retail_price, 2)))"
                                            class="px-2.5 py-1 text-xs rounded border border-indigo-200 bg-indigo-50 text-indigo-700 font-medium hover:bg-indigo-100">
                                        Barcode
                                    </button>

                                    @can('is-owner')
                                        <a href="{{ route('products.edit', $product) }}"
                                           class="px-2.5 py-1 text-xs rounded border border-slate-200 text-slate-700 hover:bg-slate-100">
                                            Edit
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()?->role === 'owner' ? 9 : 8 }}" class="px-4 py-10 text-center text-slate-400">
                                No products found matching your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100">
            {{ $products->links() }}
        </div>
    </div>

    <!-- Print Barcode Labels Modal -->
    <div x-show="labelModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="labelModalOpen = false"
             class="bg-white rounded-xl shadow-xl w-full max-w-md p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">Print Barcode Labels</h3>
                <button type="button" @click="labelModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
            </div>

            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-sm">
                <div class="font-semibold text-slate-900" x-text="activeProduct.name"></div>
                <div class="text-xs font-mono text-slate-500 mt-0.5">
                    Code: <span x-text="activeProduct.code"></span> | MRP: ₹<span x-text="activeProduct.mrp"></span>
                </div>
            </div>

            <form action="{{ route('labels.print') }}" method="POST" target="_blank" class="space-y-4">
                @csrf
                <input type="hidden" name="items[0][product_id]" :value="activeProduct.id">

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Label Paper / Printer Format</label>
                    <select name="format" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                        <option value="thermal_50x25">Thermal Label 50×25mm (1-up)</option>
                        <option value="thermal_38x25_2up">Thermal Label 38×25mm (2-up)</option>
                        <option value="a4_sticker_sheet">A4 Sticker Sheet (4 columns)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Number of Labels to Print *</label>
                    <input type="number" name="items[0][qty]" x-model.number="labelQty" min="1" max="500" required
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 font-mono text-sm">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="labelModalOpen = false"
                            class="px-4 py-2 text-sm rounded-lg border border-slate-300 hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 text-sm rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700">
                        Generate & Print
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function productIndexApp() {
    return {
        labelModalOpen: false,
        labelQty: 10,
        activeProduct: { id: null, name: '', code: '', mrp: '0.00' },
        openLabelModal(id, name, code, mrp) {
            this.activeProduct = { id, name, code, mrp };
            this.labelQty = 10;
            this.labelModalOpen = true;
        }
    }
}
</script>
@endsection