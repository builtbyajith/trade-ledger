@extends('layouts.app')

@section('title', 'New Billing / POS')

@section('content')
<div x-data="posApp(@js($products), @js($customers), @js($settings))" class="p-4 space-y-4">

    <!-- Error Banner -->
    <div x-show="errorMessage" x-cloak
         class="px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm flex justify-between items-center">
        <span x-text="errorMessage"></span>
        <button type="button" @click="errorMessage = ''" class="text-red-500 hover:text-red-700 font-bold">&times;</button>
    </div>

    <!-- Top Controls -->
    <div class="flex flex-wrap items-center justify-between gap-4 bg-white p-4 rounded-xl shadow-sm border border-slate-200">
        <div class="flex items-center gap-2">
            <button type="button" @click="setBillingMode('retail')"
                :class="billingMode === 'retail' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700'"
                class="px-4 py-2 rounded-lg text-sm font-medium">Retail</button>
            <button type="button" @click="setBillingMode('wholesale')"
                :class="billingMode === 'wholesale' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700'"
                class="px-4 py-2 rounded-lg text-sm font-medium">Wholesale</button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <select x-model="customerId" @change="onCustomerSelect()"
                class="border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                <option value="">Walk-in Customer</option>
                <template x-for="c in customers" :key="c.id">
                    <option :value="c.id" x-text="c.name + (c.phone ? ' (' + c.phone + ')' : '')"></option>
                </template>
            </select>

            <input type="text" x-model="customerName" placeholder="Customer Name"
                class="border border-slate-300 rounded-lg px-3 py-2 w-44 text-sm">

            <input type="text" x-model="customerGstin" placeholder="Buyer GSTIN (Optional)"
                class="border border-slate-300 rounded-lg px-3 py-2 uppercase w-52 text-sm font-mono">

            <span class="text-xs px-2.5 py-1.5 rounded bg-slate-100 font-mono"
                x-text="isIntraState ? 'Intra-State (CGST+SGST)' : 'Inter-State (IGST)'"></span>
        </div>
    </div>

    <!-- Product Search -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 relative">
        <input type="text" x-model="search" placeholder="Search PVC pipe, fitting, SKU, or scan barcode..."
            class="w-full border border-slate-300 rounded-lg px-4 py-2.5 text-sm">
        <div x-show="search.length > 1" x-cloak class="mt-2 max-h-60 overflow-y-auto divide-y border border-slate-200 rounded-lg">
            <template x-for="p in filteredProducts" :key="p.id">
                <button type="button" @click="addItem(p)"
                    class="w-full text-left px-4 py-2 hover:bg-blue-50 flex justify-between text-sm">
                    <span>
                        <strong x-text="p.name"></strong>
                        <span class="text-slate-500" x-text="'(' + p.sku + ')'"></span>
                    </span>
                    <span class="font-mono">
                        ₹<span x-text="billingMode === 'wholesale' ? p.wholesale_price : p.retail_price"></span> /
                        <span x-text="p.base_unit"></span>
                    </span>
                </button>
            </template>
        </div>
    </div>

    <!-- Cart Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                <tr>
                    <th class="p-3">Item</th>
                    <th class="p-3">Unit</th>
                    <th class="p-3">Qty</th>
                    <th class="p-3">Rate</th>
                    <th class="p-3">GST%</th>
                    <th class="p-3 text-right">Line Total</th>
                    <th class="p-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <template x-for="(item, idx) in cart" :key="idx">
                    <tr>
                        <td class="p-3 font-medium" x-text="item.name"></td>
                        <td class="p-3">
                            <select x-model="item.unit_used" @change="recalcUnit(item)" class="border border-slate-300 rounded px-2 py-1">
                                <option :value="item.base_unit" x-text="item.base_unit"></option>
                                <template x-if="item.secondary_unit">
                                    <option :value="item.secondary_unit" x-text="item.secondary_unit + ' (x' + item.conversion_factor + ')'"></option>
                                </template>
                            </select>
                        </td>
                        <td class="p-3">
                            <input type="number" step="0.001" min="0.001" x-model.number="item.quantity"
                                class="border border-slate-300 rounded px-2 py-1 w-24 text-right font-mono">
                        </td>
                        <td class="p-3 font-mono" x-text="item.unit_price.toFixed(2)"></td>
                        <td class="p-3 font-mono" x-text="item.gst_rate + '%'"></td>
                        <td class="p-3 text-right font-mono font-semibold" x-text="(item.quantity * item.unit_price).toFixed(2)"></td>
                        <td class="p-3 text-right">
                            <button type="button" @click="cart.splice(idx, 1)" class="text-rose-600 hover:underline text-xs">Remove</button>
                        </td>
                    </tr>
                </template>
                <tr x-show="cart.length === 0">
                    <td colspan="7" class="p-8 text-center text-slate-400">Search and click a product above to add it to the bill.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- E-Way Bill Alert Box -->
    <div x-show="requiresEwayBill" x-cloak class="bg-amber-50 border border-amber-300 rounded-xl p-4 space-y-2">
        <div class="font-semibold text-amber-800 text-sm">E-Way Bill Required (Threshold Exceeded)</div>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="text" x-model="vehicleNo" placeholder="Vehicle No (e.g., TN 38 AB 1234)" class="border border-amber-300 rounded px-3 py-2 uppercase bg-white text-sm">
            <input type="text" x-model="transporterName" placeholder="Transporter Name" class="border border-amber-300 rounded px-3 py-2 bg-white text-sm">
            <input type="text" x-model="transporterId" placeholder="Transporter ID (Optional)" class="border border-amber-300 rounded px-3 py-2 uppercase bg-white text-sm">
            <input type="number" x-model.number="distanceKm" placeholder="Distance (km)" class="border border-amber-300 rounded px-3 py-2 bg-white text-sm">
        </div>
    </div>

    <!-- Totals, Payment & Actions -->
    <div class="flex flex-wrap justify-between items-end gap-4 bg-white p-4 rounded-xl shadow-sm border border-slate-200">
        <div class="flex flex-wrap gap-3">
            <div>
                <label class="text-xs text-slate-500">Freight / Loading (₹)</label>
                <input type="number" step="0.01" min="0" x-model.number="freight" class="block border border-slate-300 rounded-lg px-3 py-2 w-36 text-sm font-mono">
            </div>
            <div>
                <label class="text-xs text-slate-500">Paid Now (₹)</label>
                <input type="number" step="0.01" min="0" x-model.number="paidAmount" class="block border border-slate-300 rounded-lg px-3 py-2 w-36 text-sm font-mono">
            </div>
            <div>
                <label class="text-xs text-slate-500">Payment Mode</label>
                <select x-model="paymentMode" class="block border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                    <option value="Cash">Cash</option>
                    <option value="UPI">UPI</option>
                    <option value="NEFT/RTGS">NEFT/RTGS</option>
                    <option value="Cheque">Cheque</option>
                </select>
            </div>
            <div>
                <label class="text-xs text-slate-500">Ref No (Optional)</label>
                <input type="text" x-model="paymentReference" placeholder="UPI / Cheque No" class="block border border-slate-300 rounded-lg px-3 py-2 w-36 text-sm">
            </div>
        </div>

        <div class="text-right space-y-2">
            <div class="text-xl font-bold text-slate-900">Grand Total: ₹<span x-text="grandTotal.toFixed(0)"></span></div>
            <div class="flex gap-2">
                <button type="button" :disabled="isSubmitting" @click="submit('estimate')"
                    class="bg-slate-700 hover:bg-slate-800 disabled:opacity-50 text-white px-4 py-2 rounded-lg text-sm font-medium">
                    <span x-text="isSubmitting ? 'Saving...' : 'Save as Estimate/Challan'"></span>
                </button>
                <button type="button" :disabled="isSubmitting" @click="submit('tax_invoice')"
                    class="bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white px-5 py-2 rounded-lg text-sm font-semibold">
                    <span x-text="isSubmitting ? 'Saving...' : 'Generate GST Invoice'"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function posApp(products, customers, settings) {
    return {
        products,
        customers,
        settings,
        billingMode: 'retail',
        search: '',
        customerId: '',
        customerName: 'Walk-in Customer',
        customerGstin: '',
        freight: 0,
        paidAmount: 0,
        paymentMode: 'Cash',
        paymentReference: '',
        vehicleNo: '',
        transporterName: '',
        transporterId: '',
        distanceKm: 0,
        cart: [],
        isSubmitting: false,
        errorMessage: '',

        get posCode() {
            const g = this.customerGstin.trim().toUpperCase();
            return /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/.test(g)
                ? g.substring(0, 2)
                : this.settings.state_code;
        },
        get isIntraState() {
            return this.posCode === this.settings.state_code;
        },
        get filteredProducts() {
            const q = this.search.toLowerCase();
            return this.products.filter(p =>
                p.name.toLowerCase().includes(q) ||
                p.sku.toLowerCase().includes(q) ||
                (p.barcode || '').toLowerCase().includes(q)
            ).slice(0, 12);
        },
        get grandTotal() {
            const sub = this.cart.reduce((s, i) => s + (Number(i.quantity) * Number(i.unit_price)), 0);
            return Math.round(sub + Number(this.freight || 0));
        },
        get requiresEwayBill() {
            const limit = this.isIntraState
                ? (this.settings.eway_intra_use_50k ? 50000 : Number(this.settings.eway_intra_state_limit))
                : Number(this.settings.eway_inter_state_limit);
            return this.grandTotal > limit;
        },
        onCustomerSelect() {
            const c = this.customers.find(x => String(x.id) === String(this.customerId));
            if (c) {
                this.customerName = c.name;
                this.customerGstin = c.gstin || '';
            } else {
                this.customerName = 'Walk-in Customer';
                this.customerGstin = '';
            }
        },
        setBillingMode(mode) {
            this.billingMode = mode;
            this.cart.forEach(item => {
                const p = this.products.find(x => x.id === item.product_id);
                const baseRate = mode === 'wholesale' ? Number(p.wholesale_price) : Number(p.retail_price);
                item.unit_price = item.unit_used === p.secondary_unit ? baseRate * Number(p.conversion_factor) : baseRate;
            });
        },
        addItem(p) {
            const baseRate = this.billingMode === 'wholesale' ? Number(p.wholesale_price) : Number(p.retail_price);
            this.cart.push({
                product_id: p.id,
                name: p.name,
                base_unit: p.base_unit,
                secondary_unit: p.secondary_unit,
                conversion_factor: Number(p.conversion_factor),
                unit_used: p.base_unit,
                quantity: 1,
                unit_price: baseRate,
                gst_rate: Number(p.gst_rate),
                is_tax_inclusive: p.is_tax_inclusive
            });
            this.search = '';
        },
        recalcUnit(item) {
            const p = this.products.find(x => x.id === item.product_id);
            const baseRate = this.billingMode === 'wholesale' ? Number(p.wholesale_price) : Number(p.retail_price);
            item.unit_price = item.unit_used === p.secondary_unit ? baseRate * Number(p.conversion_factor) : baseRate;
        },
        async submit(docType) {
            this.errorMessage = '';

            if (this.cart.length === 0) {
                this.errorMessage = 'Add at least one product to the bill before saving.';
                return;
            }

            if (docType === 'tax_invoice' && this.requiresEwayBill && !this.vehicleNo.trim()) {
                if (!confirm('E-Way Bill is required for this total, and Vehicle No is blank. Continue saving?')) {
                    return;
                }
            }

            this.isSubmitting = true;

            const payload = {
                doc_type: docType,
                billing_mode: this.billingMode,
                customer_id: this.customerId || null,
                customer_name: this.customerName?.trim() || 'Walk-in Customer',
                customer_gstin: this.customerGstin?.trim().toUpperCase() || null,
                freight_loading_charges: Number(this.freight || 0),
                paid_amount: Number(this.paidAmount || 0),
                payment_mode: this.paymentMode || 'Cash',
                payment_reference: this.paymentReference?.trim() || null,
                vehicle_no: this.vehicleNo?.trim().toUpperCase() || null,
                transporter_name: this.transporterName?.trim() || null,
                transporter_id: this.transporterId?.trim().toUpperCase() || null,
                distance_km: Number(this.distanceKm || 0),
                items: this.cart.map(item => ({
                    product_id: item.product_id,
                    unit_used: item.unit_used,
                    quantity: Number(item.quantity),
                })),
            };

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                const response = await fetch('{{ route('pos.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(payload),
                });

                const data = await response.json();

                if (!response.ok) {
                    const firstError = data.errors
                        ? Object.values(data.errors).flat()[0]
                        : (data.message || 'Unable to save invoice.');
                    this.errorMessage = firstError;
                    return;
                }

                // Reset POS for the next customer
                this.cart = [];
                this.search = '';
                this.customerId = '';
                this.customerName = 'Walk-in Customer';
                this.customerGstin = '';
                this.freight = 0;
                this.paidAmount = 0;
                this.paymentReference = '';
                this.vehicleNo = '';
                this.transporterName = '';
                this.transporterId = '';
                this.distanceKm = 0;

                if (data.auto_print && data.print_url) {
                    window.open(data.print_url, '_blank');
                } else {
                    window.location.href = data.print_url;
                }
            } catch (err) {
                this.errorMessage = 'Network error while saving to local server. Check if Laragon/MySQL is running.';
                console.error(err);
            } finally {
                this.isSubmitting = false;
            }
        }
    }
}
</script>
@endsection