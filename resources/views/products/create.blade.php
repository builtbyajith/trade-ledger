@extends('layouts.app')

@section('title', 'Add New Product')

@section('content')
<div x-data="productForm({
        baseUnit: '{{ old('base_unit', 'Piece') }}',
        secondaryUnit: '{{ old('secondary_unit', '') }}',
        conversionFactor: {{ old('conversion_factor', 1) ?: 1 }},
        purchasePrice: {{ old('purchase_price', 0) ?: 0 }},
        retailPrice: {{ old('retail_price', 0) ?: 0 }},
        wholesalePrice: {{ old('wholesale_price', 0) ?: 0 }},
     })" class="p-6 space-y-6 max-w-4xl">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('products.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; Back to Products</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Add New Product</h1>
            <p class="text-sm text-slate-500">Define HSN, GST rate, multi-unit conversions, and opening inventory.</p>
        </div>
    </div>

    <!-- Validation Errors -->
    @if($errors->any())
        <div class="px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('products.store') }}" method="POST" class="space-y-6">
        @csrf

        <!-- 1. Basic Details -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="font-semibold text-slate-900">1. Product Identity & Tax</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Product Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           placeholder="e.g., UPVC Pipe 1 Inch (3m Length)"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Category *</label>
                    <select name="category_id" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) old('category_id') === (string) $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">SKU (Unique) *</label>
                    <input type="text" name="sku" value="{{ old('sku') }}" required maxlength="64"
                           placeholder="e.g., PVC-PIPE-1IN"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm uppercase font-mono">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Barcode (Optional)</label>
                    <input type="text" name="barcode" value="{{ old('barcode') }}" maxlength="64"
                           placeholder="Leave blank to use SKU for labels"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">HSN Code *</label>
                        <input type="text" name="hsn_code" value="{{ old('hsn_code') }}" required maxlength="8"
                               placeholder="3917"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">GST Rate *</label>
                        <select name="gst_rate" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono bg-white">
                            @foreach([0, 5, 12, 18, 28] as $rate)
                                <option value="{{ $rate }}" {{ (string) old('gst_rate', '18') === (string) $rate ? 'selected' : '' }}>
                                    {{ $rate }}%
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Multi-Unit Configuration -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="font-semibold text-slate-900">2. Units & Conversion</h2>
                <p class="text-xs text-slate-500">Inventory is always stored in the Base Unit. Use Secondary Unit for selling by Bundle, Box, Coil, or Bag.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Base Unit *</label>
                    <input type="text" name="base_unit" x-model="baseUnit" required list="base-units"
                           placeholder="Piece, Kg, Meter, Feet"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                    <datalist id="base-units">
                        <option value="Piece">
                        <option value="Length">
                        <option value="Feet">
                        <option value="Meter">
                        <option value="Kg">
                        <option value="Liter">
                    </datalist>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Secondary Unit (Optional)</label>
                    <input type="text" name="secondary_unit" x-model="secondaryUnit" list="sec-units"
                           placeholder="Bundle, Box, Coil, Bag"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                    <datalist id="sec-units">
                        <option value="Bundle">
                        <option value="Box">
                        <option value="Coil">
                        <option value="Bag">
                        <option value="Carton">
                    </datalist>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Conversion Factor</label>
                    <input type="number" step="0.001" min="0.001" name="conversion_factor" x-model.number="conversionFactor"
                           :disabled="!secondaryUnit.trim()"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono disabled:bg-slate-100">
                    <p x-show="secondaryUnit.trim()" class="text-[11px] text-indigo-700 mt-1 font-medium">
                        1 <span x-text="secondaryUnit"></span> = <span x-text="Number(conversionFactor || 1).toFixed(3)"></span> <span x-text="baseUnit || 'unit'"></span>
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Pricing -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="font-semibold text-slate-900">3. Pricing (Per Base Unit)</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Purchase Cost (₹) *</label>
                    <input type="number" step="0.01" min="0" name="purchase_price" x-model.number="purchasePrice" required
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Retail Price / MRP (₹) *</label>
                    <input type="number" step="0.01" min="0" name="retail_price" x-model.number="retailPrice" required
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    <p class="text-[11px] text-emerald-700 mt-1 font-mono" x-show="retailPrice > 0 && purchasePrice > 0">
                        Margin: ₹<span x-text="(retailPrice - purchasePrice).toFixed(2)"></span>
                        (<span x-text="(((retailPrice - purchasePrice) / retailPrice) * 100).toFixed(1)"></span>%)
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Wholesale Price (₹) *</label>
                    <input type="number" step="0.01" min="0" name="wholesale_price" x-model.number="wholesalePrice" required
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    <p class="text-[11px] text-indigo-700 mt-1 font-mono" x-show="wholesalePrice > 0 && purchasePrice > 0">
                        Margin: ₹<span x-text="(wholesalePrice - purchasePrice).toFixed(2)"></span>
                        (<span x-text="(((wholesalePrice - purchasePrice) / wholesalePrice) * 100).toFixed(1)"></span>%)
                    </p>
                </div>
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer pt-1">
                <input type="hidden" name="is_tax_inclusive" value="0">
                <input type="checkbox" name="is_tax_inclusive" value="1"
                       {{ old('is_tax_inclusive', true) ? 'checked' : '' }}
                       class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>Selling prices are <strong>Tax Inclusive</strong> (GST is backed out automatically on invoice)</span>
            </label>
        </div>

        <!-- 4. Stock -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="font-semibold text-slate-900">4. Initial Inventory & Alerts</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Opening Stock (in Base Unit)</label>
                    <input type="number" step="0.001" min="0" name="opening_stock" value="{{ old('opening_stock', '0.000') }}"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    <p class="text-[11px] text-slate-500 mt-1">Logged automatically as an adjustment entry in the immutable stock ledger.</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Low Stock Alert Qty *</label>
                    <input type="number" step="0.001" min="0" name="low_stock_alert_qty" value="{{ old('low_stock_alert_qty', '10.000') }}" required
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex justify-end gap-2">
            <a href="{{ route('products.index') }}"
               class="px-5 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-50">
                Cancel
            </a>
            <button type="submit"
                    class="px-6 py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                Save Product
            </button>
        </div>
    </form>
</div>

<script>
function productForm(initial) {
    return {
        baseUnit: initial.baseUnit || 'Piece',
        secondaryUnit: initial.secondaryUnit || '',
        conversionFactor: Number(initial.conversionFactor || 1),
        purchasePrice: Number(initial.purchasePrice || 0),
        retailPrice: Number(initial.retailPrice || 0),
        wholesalePrice: Number(initial.wholesalePrice || 0),
    }
}
</script>
@endsection