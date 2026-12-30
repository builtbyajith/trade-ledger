@extends('layouts.app')

@section('title', 'New Purchase Entry (GSTR-2B ITC)')

@section('content')
<div x-data="purchaseApp(@js($products), @js($settings), @js($suppliers))" class="p-6 space-y-5">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">New Purchase Entry (Stock-In &amp; ITC)</h1>
            <p class="text-sm text-slate-500">Record supplier tax invoices to increase inventory and build your GSTR-2B Input Tax Credit register.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="openLabelModal()"
                :disabled="items.length === 0"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-50 disabled:opacity-50">
                Print Barcode Labels
            </button>
            <a href="{{ route('purchases.index') }}"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-50">
                Back to Purchases
            </a>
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

    <form action="{{ route('purchases.store') }}" method="POST" @submit="return validateBeforeSubmit()" class="space-y-5">
        @csrf

        <!-- Supplier & Invoice Header -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="lg:col-span-2">
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-medium text-slate-700">Supplier *</label>
                    <button type="button" @click="supplierModalOpen = true"
                        class="text-xs font-semibold text-indigo-600 hover:underline">
                        + New Supplier
                    </button>
                </div>
                <select name="supplier_id" x-model="selectedSupplierId" @change="onSupplierSelect()"
                    class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white mb-2">
                    <option value="">-- Select Saved Supplier (or type below) --</option>
                    <template x-for="s in suppliers" :key="s.id">
                        <option :value="String(s.id)" x-text="s.name + (s.gstin ? ' (' + s.gstin + ')' : '')"></option>
                    </template>
                </select>
                <input type="text" name="supplier_name" x-model="supplierName" required
                    placeholder="Supplier Name *"
                    class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">
                    Supplier GSTIN
                    <span class="ml-1 font-mono text-[11px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600"
                        x-text="isIntraState ? 'CGST+SGST' : 'IGST'"></span>
                </label>
                <input type="text" name="supplier_gstin" x-model="supplierGstin" maxlength="15"
                    placeholder="33AAAAA0000A1Z5 (Optional)"
                    class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm uppercase font-mono">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Supplier Invoice No *</label>
                <input type="text" name="supplier_invoice_no" value="{{ old('supplier_invoice_no') }}" required
                    placeholder="e.g., SUP/26-27/1042"
                    class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Invoice Date *</label>
                <input type="date" name="invoice_date" value="{{ old('invoice_date', now()->toDateString()) }}" required
                    class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>

        <!-- Product Search Bar -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 relative">
            <label class="block text-xs font-medium text-slate-600 mb-1">Add Product to Purchase Bill</label>
            <input type="text" x-model="search"
                placeholder="Search by product name, SKU, or scan barcode..."
                class="w-full border border-slate-300 rounded-lg px-4 py-2.5 text-sm">

            <div x-show="search.length > 1" x-cloak
                class="mt-2 max-h-60 overflow-y-auto divide-y border border-slate-200 rounded-lg bg-white">
                <template x-for="p in filteredProducts" :key="p.id">
                    <button type="button" @click="addItem(p)"
                        class="w-full text-left px-4 py-2 hover:bg-blue-50 flex items-center justify-between text-sm">
                        <span>
                            <strong x-text="p.name"></strong>
                            <span class="text-slate-500 font-mono text-xs" x-text="'(' + p.sku + ')'"></span>
                        </span>
                        <span class="text-xs font-mono text-slate-600">
                            Cost: ₹<span x-text="Number(p.purchase_price || 0).toFixed(2)"></span> |
                            Retail: ₹<span x-text="Number(p.retail_price || 0).toFixed(2)"></span> |
                            Stock: <span x-text="Number(p.current_stock).toFixed(3)"></span> <span x-text="p.base_unit"></span>
                        </span>
                    </button>
                </template>
                <div x-show="filteredProducts.length === 0" class="px-4 py-3 text-xs text-slate-400">
                    No matching products found.
                </div>
            </div>
        </div>

        <!-- Stock-In Line Items Table -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="p-3">Product</th>
                        <th class="p-3">Unit</th>
                        <th class="p-3">Billed Qty</th>
                        <th class="p-3">Damaged Qty</th>
                        <th class="p-3">Base Stock In</th>
                        <th class="p-3">Unit Cost (Excl. Tax)</th>
                        <th class="p-3">Update Selling Prices &amp; Margin</th>
                        <th class="p-3">GST %</th>
                        <th class="p-3 text-right">Taxable</th>
                        <th class="p-3 text-right">Tax (ITC)</th>
                        <th class="p-3 text-right">Line Total</th>
                        <th class="p-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(item, idx) in items" :key="idx">
                        <tr :class="costChanged(item) ? 'bg-amber-50/40' : ''">
                            <td class="p-3 align-top">
                                <div class="font-medium text-slate-900" x-text="item.name"></div>
                                <div class="text-[11px] font-mono text-slate-400" x-text="item.sku"></div>
                                <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.product_id">
                            </td>

                            <td class="p-3 align-top">
                                <select :name="`items[${idx}][unit_used]`" x-model="item.unit_used" @change="recalcUnitCost(item)"
                                    class="border border-slate-300 rounded px-2 py-1 text-xs bg-white">
                                    <option :value="item.base_unit" x-text="item.base_unit"></option>
                                    <template x-if="item.secondary_unit">
                                        <option :value="item.secondary_unit"
                                            x-text="item.secondary_unit + ' (x' + item.conversion_factor + ')'"></option>
                                    </template>
                                </select>
                            </td>

                            <td class="p-3 align-top">
                                <input type="number" step="0.001" min="0.001"
                                    :name="`items[${idx}][quantity]`"
                                    x-model.number="item.quantity"
                                    class="border border-slate-300 rounded px-2 py-1 w-20 text-right font-mono text-xs">
                            </td>

                            <td class="p-3 align-top">
                                <input type="number" step="0.001" min="0" :max="item.quantity"
                                    :name="`items[${idx}][damaged_qty]`"
                                    x-model.number="item.damaged_qty"
                                    class="border border-rose-200 rounded px-2 py-1 w-20 text-right font-mono text-xs text-rose-700 bg-white">
                                <div class="text-[10px] text-slate-500 font-mono text-right mt-0.5"
                                    x-text="'Acc: ' + acceptedQtyFor(item).toFixed(3)"></div>
                            </td>

                            <td class="p-3 align-top font-mono text-xs text-emerald-700 whitespace-nowrap">
                                +<span x-text="baseQtyFor(item).toFixed(3)"></span> <span x-text="item.base_unit"></span>
                            </td>

                            <td class="p-3 align-top">
                                <input type="number" step="0.01" min="0"
                                    :name="`items[${idx}][unit_cost]`"
                                    x-model.number="item.unit_cost"
                                    class="border rounded px-2 py-1 w-24 text-right font-mono text-xs"
                                    :class="costChanged(item) ? 'border-amber-400 bg-amber-50 text-amber-900 font-semibold' : 'border-slate-300 bg-white'">
                                <div class="text-[10px] font-mono mt-0.5"
                                    :class="costChanged(item) ? 'text-amber-700 font-semibold' : 'text-slate-500'">
                                    Prev: ₹<span x-text="item.prev_unit_cost.toFixed(2)"></span>
                                    <span x-show="costChanged(item)" x-cloak> (Changed)</span>
                                </div>
                            </td>

                            <td class="p-3 align-top space-y-1.5">
                                <div class="flex items-center gap-1">
                                    <span class="text-[10px] text-slate-400 w-7">Ret</span>
                                    <input type="number" step="0.01" min="0"
                                        :name="`items[${idx}][retail_price]`"
                                        x-model.number="item.retail_price"
                                        class="border border-slate-300 rounded px-2 py-0.5 w-20 text-right font-mono text-xs bg-white">
                                    <span class="text-[10px] font-mono px-1 py-0.5 rounded whitespace-nowrap"
                                        :class="marginPercent(item, item.retail_price) >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                        x-show="marginPercent(item, item.retail_price) !== null"
                                        x-text="marginPercent(item, item.retail_price) + '%'"></span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <span class="text-[10px] text-slate-400 w-7">Whs</span>
                                    <input type="number" step="0.01" min="0"
                                        :name="`items[${idx}][wholesale_price]`"
                                        x-model.number="item.wholesale_price"
                                        class="border border-slate-300 rounded px-2 py-0.5 w-20 text-right font-mono text-xs bg-white">
                                    <span class="text-[10px] font-mono px-1 py-0.5 rounded whitespace-nowrap"
                                        :class="marginPercent(item, item.wholesale_price) >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                        x-show="marginPercent(item, item.wholesale_price) !== null"
                                        x-text="marginPercent(item, item.wholesale_price) + '%'"></span>
                                </div>
                            </td>

                            <td class="p-3 align-top">
                                <select :name="`items[${idx}][gst_rate]`" x-model.number="item.gst_rate"
                                    class="border border-slate-300 rounded px-2 py-1 text-xs font-mono bg-white">
                                    <option value="0">0%</option>
                                    <option value="5">5%</option>
                                    <option value="12">12%</option>
                                    <option value="18">18%</option>
                                    <option value="28">28%</option>
                                </select>
                            </td>

                            <td class="p-3 align-top text-right font-mono text-xs" x-text="'₹' + lineTaxable(item).toFixed(2)"></td>
                            <td class="p-3 align-top text-right font-mono text-xs text-indigo-700" x-text="'₹' + lineTax(item).toFixed(2)"></td>
                            <td class="p-3 align-top text-right font-mono text-xs font-semibold" x-text="'₹' + lineTotal(item).toFixed(2)"></td>

                            <td class="p-3 align-top text-right">
                                <button type="button" @click="items.splice(idx, 1)"
                                    class="text-rose-600 hover:underline text-xs">Remove</button>
                            </td>
                        </tr>
                    </template>

                    <tr x-show="items.length === 0">
                        <td colspan="12" class="p-8 text-center text-slate-400">
                            Search and select products above to add stock-in rows.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Summary & Submit -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 space-y-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Notes / Transport Ref (Optional)</label>
                    <textarea name="notes" rows="3" placeholder="Lorry receipt no, unloading notes..."
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">{{ old('notes') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Amount Paid Now (₹)</label>
                    <input type="number" step="0.01" min="0" name="paid_amount" x-model.number="paidAmount"
                        placeholder="0.00 (Unpaid / Credit)"
                        class="w-full max-w-xs border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    <div class="text-xs text-slate-500 mt-1 font-mono">
                        Balance Payable: ₹<span x-text="Math.max(0, totals.grandTotal - Number(paidAmount || 0)).toFixed(2)"></span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-600">Taxable Total</span>
                    <span class="font-mono" x-text="'₹' + totals.taxable.toFixed(2)"></span>
                </div>
                <template x-if="isIntraState">
                    <div class="space-y-1">
                        <div class="flex justify-between text-indigo-700">
                            <span>CGST (ITC)</span>
                            <span class="font-mono" x-text="'₹' + totals.cgst.toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between text-indigo-700">
                            <span>SGST (ITC)</span>
                            <span class="font-mono" x-text="'₹' + totals.sgst.toFixed(2)"></span>
                        </div>
                    </div>
                </template>
                <template x-if="!isIntraState">
                    <div class="flex justify-between text-indigo-700">
                        <span>IGST (ITC)</span>
                        <span class="font-mono" x-text="'₹' + totals.igst.toFixed(2)"></span>
                    </div>
                </template>
                <div class="flex justify-between text-slate-500">
                    <span>Round Off</span>
                    <span class="font-mono" x-text="'₹' + totals.roundOff.toFixed(2)"></span>
                </div>
                <div class="flex justify-between text-lg font-bold text-slate-900 border-t border-slate-200 pt-2">
                    <span>Grand Total</span>
                    <span class="font-mono" x-text="'₹' + totals.grandTotal.toFixed(2)"></span>
                </div>

                <div class="pt-3 flex flex-wrap justify-end gap-2">
                    <button type="button" @click="openLabelModal()" :disabled="items.length === 0"
                        class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 font-medium hover:bg-slate-50 disabled:opacity-50">
                        Print Barcode Labels
                    </button>
                    <button type="submit"
                        class="px-6 py-2 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700">
                        Save Purchase &amp; Add Stock
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- Quick + New Supplier Modal -->
    <div x-show="supplierModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="supplierModalOpen = false"
             class="bg-white rounded-xl shadow-xl w-full max-w-md p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">Quick Add Supplier</h3>
                <button type="button" @click="supplierModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Supplier Name *</label>
                    <input type="text" x-model="newSupplier.name" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">GSTIN (15 chars)</label>
                        <input type="text" x-model="newSupplier.gstin" maxlength="15" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">State Code</label>
                        <input type="text" x-model="newSupplier.state_code" maxlength="2" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Phone</label>
                    <input type="text" x-model="newSupplier.phone" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                </div>
                <p x-show="supplierError" x-text="supplierError" class="text-xs text-rose-600"></p>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="supplierModalOpen = false" class="px-4 py-2 text-sm rounded-lg border border-slate-300">Cancel</button>
                <button type="button" @click="saveQuickSupplier()" class="px-4 py-2 text-sm rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Save &amp; Select</button>
            </div>
        </div>
    </div>

    <!-- Print Barcode Labels Modal -->
    <div x-show="labelModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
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
                    <select name="format" x-model="labelFormat"
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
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
                        Generate &amp; Print Labels
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function purchaseApp(products, settings, suppliers) {
    return {
        products,
        settings,
        suppliers: suppliers || [],
        selectedSupplierId: '',
        supplierName: '',
        supplierGstin: '',
        paidAmount: 0,
        search: '',
        items: [],
        labelModalOpen: false,
        labelFormat: settings.label_format || 'thermal_50x25',
        labelRows: [],
        supplierModalOpen: false,
        supplierError: '',
        newSupplier: {
            name: '',
            gstin: '',
            state_code: settings.state_code || '33',
            phone: '',
        },

        onSupplierSelect() {
            const s = this.suppliers.find(x => String(x.id) === String(this.selectedSupplierId));
            if (s) {
                this.supplierName = s.name;
                this.supplierGstin = s.gstin || '';
            }
        },
        async saveQuickSupplier() {
            this.supplierError = '';
            if (!this.newSupplier.name.trim()) {
                this.supplierError = 'Supplier name is required.';
                return;
            }
            try {
                const res = await fetch('{{ route('suppliers.quickStore') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify(this.newSupplier),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.supplierError = data.message || 'Could not save supplier.';
                    return;
                }
                this.suppliers.push(data.supplier);
                this.selectedSupplierId = String(data.supplier.id);
                this.supplierName = data.supplier.name;
                this.supplierGstin = data.supplier.gstin || '';
                this.newSupplier = { name: '', gstin: '', state_code: this.settings.state_code || '33', phone: '' };
                this.supplierModalOpen = false;
            } catch (e) {
                this.supplierError = 'Network error while saving supplier.';
            }
        },
        get supplierStateCode() {
            const g = this.supplierGstin.trim().toUpperCase();
            return /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/.test(g)
                ? g.substring(0, 2)
                : this.settings.state_code;
        },
        get isIntraState() {
            return this.supplierStateCode === this.settings.state_code;
        },
        get filteredProducts() {
            const q = this.search.toLowerCase();
            return this.products.filter(p =>
                p.name.toLowerCase().includes(q) ||
                p.sku.toLowerCase().includes(q) ||
                (p.barcode || '').toLowerCase().includes(q)
            ).slice(0, 12);
        },
        addItem(p) {
            const baseCost = Number(p.purchase_price || 0);
            this.items.push({
                product_id: p.id,
                name: p.name,
                sku: p.sku,
                base_unit: p.base_unit,
                secondary_unit: p.secondary_unit,
                conversion_factor: Number(p.conversion_factor || 1),
                unit_used: p.base_unit,
                quantity: 1,
                damaged_qty: 0,
                prev_unit_cost: baseCost,
                unit_cost: baseCost,
                retail_price: Number(p.retail_price || 0),
                wholesale_price: Number(p.wholesale_price || 0),
                gst_rate: Number(p.gst_rate || 18),
            });
            this.search = '';
        },
        recalcUnitCost(item) {
            const p = this.products.find(x => x.id === item.product_id);
            if (!p) return;
            const baseCost = Number(p.purchase_price || 0);
            const scaled = (item.secondary_unit && item.unit_used === item.secondary_unit)
                ? Number((baseCost * item.conversion_factor).toFixed(2))
                : baseCost;
            item.prev_unit_cost = scaled;
            item.unit_cost = scaled;
        },
        costChanged(item) {
            return Number((item.unit_cost || 0).toFixed(2)) !== Number((item.prev_unit_cost || 0).toFixed(2));
        },
        marginPercent(item, sellPrice) {
            const cost = Number(item.unit_cost || 0);
            const sell = Number(sellPrice || 0);
            if (cost <= 0 || sell <= 0) return null;
            return Number((((sell - cost) / cost) * 100).toFixed(1));
        },
        acceptedQtyFor(item) {
            const billed = Number(item.quantity || 0);
            const damaged = Math.min(billed, Math.max(0, Number(item.damaged_qty || 0)));
            return Math.max(0, billed - damaged);
        },
        baseQtyFor(item) {
            const factor = (item.secondary_unit && item.unit_used === item.secondary_unit)
                ? item.conversion_factor
                : 1;
            return this.acceptedQtyFor(item) * factor;
        },
        lineTaxable(item) {
            return Number((Number(item.quantity || 0) * Number(item.unit_cost || 0)).toFixed(2));
        },
        lineTax(item) {
            return Number((this.lineTaxable(item) * (Number(item.gst_rate || 0) / 100)).toFixed(2));
        },
        lineTotal(item) {
            return Number((this.lineTaxable(item) + this.lineTax(item)).toFixed(2));
        },
        get totals() {
            let taxable = 0, cgst = 0, sgst = 0, igst = 0;

            this.items.forEach(item => {
                const t = this.lineTaxable(item);
                const tax = this.lineTax(item);
                taxable += t;

                if (this.isIntraState) {
                    const c = Number((tax / 2).toFixed(2));
                    const s = Number((tax - c).toFixed(2));
                    cgst += c;
                    sgst += s;
                } else {
                    igst += tax;
                }
            });

            const raw = Number((taxable + cgst + sgst + igst).toFixed(2));
            const grandTotal = Math.round(raw);
            const roundOff = Number((grandTotal - raw).toFixed(2));

            return {
                taxable: Number(taxable.toFixed(2)),
                cgst: Number(cgst.toFixed(2)),
                sgst: Number(sgst.toFixed(2)),
                igst: Number(igst.toFixed(2)),
                roundOff,
                grandTotal,
            };
        },
        openLabelModal() {
            this.labelRows = this.items.map(item => ({
                product_id: item.product_id,
                name: item.name,
                sku: item.sku,
                qty: Math.max(1, Math.round(this.baseQtyFor(item))),
            }));
            this.labelModalOpen = true;
        },
        validateBeforeSubmit() {
            if (this.items.length === 0) {
                alert('Please add at least one product before saving the purchase.');
                return false;
            }
            return true;
        },
    }
}
</script>
@endsection