@extends('layouts.app')

@section('title', 'POS Billing')

@section('content')
<div x-data="posApp()" x-init="init()" class="min-h-[calc(100vh-3.5rem)] lg:h-[calc(100vh-3.5rem)] flex flex-col lg:overflow-hidden p-3 sm:p-4 gap-3">

    <!-- Top Bar: Title + Multi-Bill / Hold-Cart Tabs -->
    <div class="flex flex-wrap items-center justify-between gap-2 shrink-0">
        <div>
            <h1 class="text-lg font-bold text-slate-900">New Billing / POS</h1>
            <p class="text-[11px] text-slate-500">
                Home State: <strong>{{ $settings->state_name ?? 'Tamil Nadu' }} ({{ $settings->state_code ?? '33' }})</strong> ·
                Wholesale = Tax-Exclusive (+GST) · Retail = Tax-Inclusive MRP (when enabled)
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <template x-for="(bill, bIdx) in bills" :key="bill.id">
                <div class="inline-flex items-center rounded-lg border overflow-hidden"
                     :class="activeBillIndex === bIdx ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'">
                    <button type="button" @click="switchBill(bIdx)"
                            class="px-3 py-1.5 text-xs font-semibold flex items-center gap-1.5">
                        <span x-text="bill.label"></span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px]"
                              :class="activeBillIndex === bIdx ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-700'"
                              x-text="bill.items.length"></span>
                    </button>
                    <button type="button" x-show="bills.length > 1" @click="closeBill(bIdx)"
                            title="Close held bill"
                            class="px-2 py-1.5 text-xs hover:text-rose-400">
                        &times;
                    </button>
                </div>
            </template>

            <button type="button" @click="addHoldBill()"
                    :disabled="bills.length >= 3 || (activeBill.items.length === 0 && !activeBill.customer_id)"
                    title="Add items or select a customer before holding this bill"
                    class="px-3 py-1.5 rounded-lg border border-dashed border-emerald-500 text-emerald-700 bg-emerald-50 text-xs font-semibold hover:bg-emerald-100 disabled:opacity-40 disabled:cursor-not-allowed">
                + Hold Bill
            </button>
        </div>
    </div>

    <!-- Error / Notice Banner -->
    <div x-show="errorMsg" x-cloak
         class="px-4 py-2.5 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm flex items-center justify-between">
        <span x-text="errorMsg"></span>
        <button type="button" @click="errorMsg = ''" class="text-red-500 hover:text-red-700 font-bold">&times;</button>
    </div>

    <!-- Main 2-Column Scroll-Safe Layout -->
    <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 gap-4">

        <!-- Left Column: scrolls independently on desktop -->
        <div class="lg:col-span-8 min-h-0 lg:overflow-y-auto lg:pr-1 space-y-3">

            <!-- Billing & Customer Header Controls -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Document Type</label>
                    <select x-model="activeBill.doc_type" @change="persist()"
                            class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 text-sm bg-white">
                        <option value="tax_invoice">Tax Invoice (GST)</option>
                        <option value="estimate">Estimate / Challan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Billing Mode</label>
                    <div class="grid grid-cols-2 rounded-lg border border-slate-300 overflow-hidden text-xs font-semibold">
                        <button type="button" @click="setBillingMode('retail')"
                                :class="activeBill.billing_mode === 'retail' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 hover:bg-slate-50'"
                                class="py-1.5">
                            Retail
                        </button>
                        <button type="button" @click="setBillingMode('wholesale')"
                                :class="activeBill.billing_mode === 'wholesale' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-50'"
                                class="py-1.5">
                            Wholesale
                        </button>
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[11px] font-medium text-slate-500">Customer (Optional for Walk-in)</label>
                        <button type="button" @click="openCustomerModal()"
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-emerald-600 text-white text-[11px] font-semibold shadow-sm hover:bg-emerald-700 transition cursor-pointer">
                            <span>+ New</span>
                        </button>
                    </div>
                    <select x-model="activeBill.customer_id" @change="onCustomerChange()"
                            class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 text-sm bg-white">
                        <option value="" selected>Walk-in Customer (TN 33)</option>
                        <template x-for="c in customersList" :key="c.id">
                            <option :value="String(c.id)"
                                    x-text="c.name + (c.phone ? ' · ' + c.phone : '') + ' (' + (c.state_code || '33') + ')'">
                            </option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Invoice Date</label>
                    <input type="date" x-model="activeBill.invoice_date" @change="persist()"
                           class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 text-sm font-mono">
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Place of Supply</label>
                    <select x-model="activeBill.place_of_supply_code" @change="persist()"
                            class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 text-sm bg-white">
                        @foreach($states as $st)
                            <option value="{{ $st->code }}">{{ $st->code }} — {{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Buyer Name (Walk-in)</label>
                    <input type="text" x-model="activeBill.customer_name" @input="persist()"
                           placeholder="Walk-in Customer"
                           class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 text-sm">
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Buyer GSTIN (Optional)</label>
                    <input type="text" x-model="activeBill.customer_gstin" @input="onGstinInput()"
                           maxlength="15"
                           placeholder="e.g. 33ABCDE1234F1Z5"
                           class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 text-sm font-mono uppercase">
                </div>
            </div>

            <!-- Instant Search / Barcode Scanner with Keyboard Navigation -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3 relative">
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-[11px] font-medium text-slate-500">
                        Scan Barcode or Search Product (Name / SKU / HSN)
                    </label>
                    <span class="text-[10px] text-slate-400 font-mono">↑ ↓ Navigate · Enter Add</span>
                </div>

                <input type="text" x-ref="searchInput" x-model="searchQuery"
                       @input="highlightIndex = 0; dropdownOpen = true"
                       @focus="if (searchQuery.trim().length > 0) dropdownOpen = true"
                       @keydown.arrow-down.prevent="moveHighlight(1)"
                       @keydown.arrow-up.prevent="moveHighlight(-1)"
                       @keydown.enter.prevent="selectHighlighted()"
                       @keydown.escape="dropdownOpen = false"
                       placeholder="Type product name, SKU, or scan barcode and press Enter..."
                       class="w-full border border-slate-300 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">

                <div x-show="dropdownOpen && searchQuery.trim().length > 0" x-cloak
                     @click.outside="dropdownOpen = false"
                     class="absolute left-3 right-3 top-[calc(100%-6px)] z-40 border border-slate-200 rounded-lg divide-y max-h-72 overflow-y-auto bg-white shadow-xl">
                    <template x-for="(prod, pIdx) in filteredProducts" :key="prod.id">
                        <button type="button"
                                @click="addProduct(prod)"
                                @mouseenter="highlightIndex = pIdx"
                                :class="highlightIndex === pIdx ? 'bg-emerald-50' : 'bg-white hover:bg-slate-50'"
                                class="w-full text-left px-3 py-2 flex items-center justify-between gap-3 text-sm transition">
                            <div class="min-w-0">
                                <div class="font-medium text-slate-900 truncate" x-text="prod.name"></div>
                                <div class="text-[11px] font-mono text-slate-500">
                                    SKU: <span x-text="prod.sku"></span> ·
                                    Stock: <span :class="Number(prod.current_stock) <= Number(prod.low_stock_alert_qty) ? 'text-rose-600 font-bold' : 'text-emerald-700'"
                                                 x-text="Number(prod.current_stock).toFixed(3) + ' ' + prod.base_unit"></span> ·
                                    GST: <span x-text="prod.gst_rate + '%'"></span>
                                </div>
                            </div>
                            <div class="text-right shrink-0 font-mono text-[11px] leading-tight">
                                <div class="text-slate-700">
                                    MRP: <strong>₹<span x-text="Number(prod.retail_price).toFixed(2)"></span></strong>
                                </div>
                                <div class="text-indigo-700">
                                    WS: <strong>₹<span x-text="Number(prod.wholesale_price).toFixed(2)"></span></strong>
                                </div>
                            </div>
                        </button>
                    </template>
                    <div x-show="filteredProducts.length === 0" class="px-3 py-4 text-center text-xs text-slate-400">
                        No matching products found.
                    </div>
                </div>
            </div>

            <!-- Cart Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-[11px] text-slate-500 uppercase sticky top-0 z-10 border-b border-slate-200">
                            <tr>
                                <th class="px-3 py-2">Item</th>
                                <th class="px-3 py-2 w-28">Qty</th>
                                <th class="px-3 py-2 w-32">Unit</th>
                                <th class="px-3 py-2 w-28 text-right">Rate (₹)</th>
                                <th class="px-3 py-2 w-16 text-right">GST%</th>
                                <th class="px-3 py-2 w-28 text-right">Line Total</th>
                                <th class="px-3 py-2 w-10"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(item, idx) in activeBill.items" :key="item.uid">
                                <tr>
                                    <td class="px-3 py-2 align-top">
                                        <div class="font-medium text-slate-900" x-text="item.name"></div>
                                        <div class="text-[11px] font-mono text-slate-400">
                                            HSN: <span x-text="item.hsn_code"></span>
                                            <span class="ml-1 px-1 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px]"
                                                  x-text="isLineTaxInclusive(item) ? 'MRP Incl.' : '+ GST Excl.'"></span>
                                        </div>
                                        <div x-show="isShortStock(item)" x-cloak class="mt-1">
                                            <template x-if="!allowNegativeStock">
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-semibold font-mono">
                                                    Insufficient stock: <span class="ml-1" x-text="Number(item.current_stock || 0).toFixed(3) + ' ' + item.base_unit + ' available'"></span>
                                                </span>
                                            </template>
                                            <template x-if="allowNegativeStock">
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-50 border border-amber-300 text-amber-800 text-[10px] font-semibold font-mono">
                                                    Will go negative: <span class="ml-1" x-text="Number(item.current_stock || 0).toFixed(3) + ' ' + item.base_unit + ' available'"></span>
                                                </span>
                                            </template>
                                        </div>
                                    </td>

                                    <td class="px-3 py-2 align-top">
                                        <input type="number" step="0.001" min="0.001"
                                               :id="'qty-input-' + idx"
                                               x-model.number="item.quantity"
                                               @input="persist()"
                                               @keydown.enter.prevent="focusSearch()"
                                               class="w-full border border-slate-300 rounded px-2 py-1 text-right font-mono text-xs focus:ring-2 focus:ring-emerald-500">
                                        <div x-show="item.secondary_unit && item.unit_used === item.secondary_unit"
                                             x-cloak
                                             class="text-[10px] font-mono text-indigo-700 mt-1 text-right">
                                            = <span x-text="(Number(item.quantity || 0) * Number(item.conversion_factor || 1)).toFixed(3)"></span>
                                            <span x-text="item.base_unit"></span>
                                        </div>
                                    </td>

                                    <td class="px-3 py-2 align-top">
                                        <select x-model="item.unit_used" @change="onUnitChange(item)"
                                                class="w-full border border-slate-300 rounded px-2 py-1 text-xs bg-white">
                                            <option :value="item.base_unit" x-text="item.base_unit"></option>
                                            <template x-if="item.secondary_unit">
                                                <option :value="item.secondary_unit" x-text="item.secondary_unit"></option>
                                            </template>
                                        </select>
                                    </td>

                                    <td class="px-3 py-2 align-top">
                                        <input type="number" step="0.01" min="0" x-model.number="item.unit_price"
                                               readonly
                                               title="Rate is controlled by Product Master and Retail/Wholesale mode"
                                               class="w-full border border-slate-200 bg-slate-50 rounded px-2 py-1 text-right font-mono text-xs text-slate-700 cursor-not-allowed">
                                    </td>

                                    <td class="px-3 py-2 align-top text-right font-mono text-xs text-slate-600 pt-2.5">
                                        <span x-text="Number(item.gst_rate).toFixed(0) + '%'"></span>
                                    </td>

                                    <td class="px-3 py-2 align-top text-right font-mono text-xs font-semibold text-slate-900 pt-2.5">
                                        ₹<span x-text="calcLine(item).lineTotal.toFixed(2)"></span>
                                    </td>

                                    <td class="px-3 py-2 align-top text-right pt-1.5">
                                        <button type="button" @click="removeItem(idx)"
                                                class="text-rose-500 hover:text-rose-700 text-lg leading-none">&times;</button>
                                    </td>
                                </tr>
                            </template>

                            <tr x-show="activeBill.items.length === 0">
                                <td colspan="7" class="px-4 py-10 text-center text-slate-400 text-sm">
                                    Cart is empty. Search or scan a product above to begin billing.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- E-Way Bill Alert Box -->
            <div x-show="requiresEwayBill" x-cloak
                 class="bg-amber-50 border border-amber-300 rounded-xl p-3 space-y-2">
                <div class="flex items-center justify-between">
                    <div class="text-xs font-bold text-amber-900">
                        E-Way Bill Required (Above Threshold)
                    </div>
                    <span class="text-[11px] font-mono text-amber-800">
                        Grand Total: ₹<span x-text="totals.grandTotal.toFixed(2)"></span>
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                    <input type="text" x-model="activeBill.vehicle_no" @input="persist()"
                           placeholder="Vehicle No (e.g. TN74AB1234)"
                           class="border border-amber-300 bg-white rounded-lg px-2.5 py-1.5 text-xs font-mono uppercase">
                    <input type="text" x-model="activeBill.transporter_name" @input="persist()"
                           placeholder="Transporter Name"
                           class="border border-amber-300 bg-white rounded-lg px-2.5 py-1.5 text-xs">
                    <input type="text" x-model="activeBill.transporter_id" @input="persist()"
                           placeholder="Transporter GSTIN/ID"
                           class="border border-amber-300 bg-white rounded-lg px-2.5 py-1.5 text-xs font-mono uppercase">
                    <input type="number" min="0" x-model.number="activeBill.distance_km" @input="persist()"
                           placeholder="Distance (km)"
                           class="border border-amber-300 bg-white rounded-lg px-2.5 py-1.5 text-xs font-mono">
                </div>
            </div>
        </div>

        <!-- Right Column: Sticky Pinned Bill Summary on desktop -->
        <div class="lg:col-span-4 min-h-0 lg:overflow-y-auto space-y-3">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <h2 class="font-bold text-slate-900">Bill Summary</h2>
                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full"
                          :class="isIntraState ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700'"
                          x-text="isIntraState ? 'Intra-State (CGST+SGST)' : 'Inter-State (IGST)'"></span>
                </div>

                <!-- Freight / Loading + GST Toggle -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-xs font-medium text-slate-600">Freight / Loading (₹)</label>
                        <input type="number" step="0.01" min="0" x-model.number="activeBill.freight_loading_charges" @input="persist()"
                               class="w-28 border border-slate-300 rounded-lg px-2.5 py-1 text-right font-mono text-xs">
                    </div>
                    <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 cursor-pointer">
                        <input type="checkbox" x-model="activeBill.apply_freight_gst" @change="persist()"
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>Apply GST on Freight</span>
                    </label>
                </div>

                <!-- Live Tax & Balance Due Breakup -->
                <div class="space-y-1.5 text-sm border-t border-slate-100 pt-2.5">
                    <div class="flex justify-between text-slate-600">
                        <span>Taxable Subtotal</span>
                        <span class="font-mono">₹<span x-text="totals.taxableTotal.toFixed(2)"></span></span>
                    </div>

                    <div x-show="totals.freight > 0" x-cloak class="flex justify-between text-slate-600 text-xs">
                        <span>Freight / Loading</span>
                        <span class="font-mono">₹<span x-text="totals.freight.toFixed(2)"></span></span>
                    </div>

                    <template x-if="isIntraState">
                        <div class="space-y-1">
                            <div class="flex justify-between text-slate-600 text-xs">
                                <span>CGST (₹)</span>
                                <span class="font-mono">₹<span x-text="totals.cgstTotal.toFixed(2)"></span></span>
                            </div>
                            <div class="flex justify-between text-slate-600 text-xs">
                                <span>SGST (₹)</span>
                                <span class="font-mono">₹<span x-text="totals.sgstTotal.toFixed(2)"></span></span>
                            </div>
                        </div>
                    </template>

                    <template x-if="!isIntraState">
                        <div class="flex justify-between text-slate-600 text-xs">
                            <span>IGST (₹)</span>
                            <span class="font-mono">₹<span x-text="totals.igstTotal.toFixed(2)"></span></span>
                        </div>
                    </template>

                    <div class="flex justify-between text-slate-500 text-xs">
                        <span>Round-Off</span>
                        <span class="font-mono">₹<span x-text="totals.roundOff.toFixed(2)"></span></span>
                    </div>

                    <div class="flex justify-between items-baseline border-t border-slate-200 pt-2 text-lg font-bold text-slate-900">
                        <span>Grand Total</span>
                        <span class="font-mono">₹<span x-text="totals.grandTotal.toFixed(2)"></span></span>
                    </div>

                    <div class="flex justify-between text-sm font-semibold pt-0.5"
                         :class="balanceDue > 0 ? 'text-rose-600' : 'text-emerald-700'">
                        <span>Balance Due</span>
                        <span class="font-mono">₹<span x-text="balanceDue.toFixed(2)"></span></span>
                    </div>
                </div>

                <!-- Payment Entry (Clamped to Grand Total) -->
                <div class="border-t border-slate-100 pt-2.5 space-y-2.5">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-medium text-slate-700">Paid Now (₹)</label>
                            <button type="button" @click="fillFullPaid()"
                                    class="text-[11px] font-semibold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100">
                                Full Paid
                            </button>
                        </div>
                        <input type="number" step="0.01" min="0" :max="totals.grandTotal"
                               x-model.number="activeBill.paid_amount"
                               @input="clampPaidAmount()"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 text-right font-mono text-sm font-semibold">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Payment Mode</label>
                        <select x-model="activeBill.payment_mode" @change="persist()"
                                class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                            <option value="Cash">Cash</option>
                            <option value="UPI">UPI</option>
                            <option value="NEFT/RTGS">NEFT/RTGS</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                </div>

                <!-- Walk-in Credit Sale Warning -->
                <div x-show="activeBill.customer_id === '' && balanceDue > 0 && activeBill.items.length > 0"
                    x-cloak
                    class="px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium leading-snug">
                    Walk-in customers cannot have a pending credit balance. Click <strong>'Full Paid'</strong> or select/add a Customer for Khata credit.
                </div>

                <!-- Negative Stock Block Warning (new) -->
                <div x-show="hasBlockingStockError" x-cloak
                    class="px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium leading-snug">
                    One or more items exceed available stock. Reduce the quantity or enable <strong>Allow Negative Stock Billing</strong> in Settings.
                </div>

                <!-- Submit (updated :disabled) -->
                <button type="button" @click="submitBill()"
                        :disabled="submitting || activeBill.items.length === 0 || hasBlockingStockError || (activeBill.customer_id === '' && balanceDue > 0)"
                        class="w-full py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed transition">
                    <span x-show="!submitting">Save &amp; Print Bill</span>
                    <span x-show="submitting" x-cloak>Saving...</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Quick New Customer Modal -->
    <div x-show="customerModalOpen" x-cloak
        @keydown.escape.window="customerModalOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="customerModalOpen = false"
            class="w-full max-w-md bg-white rounded-xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm">Quick Add Customer</h3>
                <button type="button" @click="customerModalOpen = false"
                        class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
            </div>

            <form @submit.prevent="saveQuickCustomer()" class="p-5 space-y-3">
                <div x-show="customerModalError" x-cloak
                    class="px-3 py-2 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs"
                    x-text="customerModalError"></div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Name *</label>
                    <input type="text" x-ref="quickCustomerName" x-model="newCustomer.name" required
                        placeholder="e.g. Sri Murugan Hardware"
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Phone</label>
                        <input type="text" x-model="newCustomer.phone" maxlength="20"
                            placeholder="9876543210"
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">GSTIN (Optional)</label>
                        <input type="text" x-model="newCustomer.gstin" maxlength="15"
                            placeholder="33ABCDE1234F1Z5"
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono uppercase">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Address</label>
                    <textarea x-model="newCustomer.address" rows="2"
                            placeholder="Street, Town, District"
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm"></textarea>
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="customerModalOpen = false"
                            class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-medium hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="submit" :disabled="savingCustomer"
                            class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 disabled:opacity-50">
                        <span x-show="!savingCustomer">Save &amp; Select</span>
                        <span x-show="savingCustomer" x-cloak>Saving...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function posApp() {
        const STORAGE_KEY = 'pvc_ledger_pos_bills_v2';
        const homeState = @js($settings->state_code ?? '33');
        const allowNegativeStock = @js((bool) ($settings->allow_negative_stock ?? false));
        const ewayIntraLimit = @js((bool) ($settings->eway_intra_use_50k ?? false) ? 50000 : (float) ($settings->eway_intra_state_limit ?? 100000));
        const ewayInterLimit = @js((float) ($settings->eway_inter_state_limit ?? 50000));
        const customersList = @js($customers->values());
        const customersMap = @js($customers->keyBy('id'));
        const productsList = @js($products);

        const makeEmptyBill = (num = 1) => ({
            id: Date.now() + Math.floor(Math.random() * 1000),
            label: `Bill ${num}`,
            doc_type: 'tax_invoice',
            billing_mode: 'retail',
            customer_id: '',
            customer_name: 'Walk-in Customer',
            customer_gstin: '',
            place_of_supply_code: homeState,
            invoice_date: '{{ now()->format('Y-m-d') }}',
            freight_loading_charges: 0,
            apply_freight_gst: true,
            paid_amount: 0,
            payment_mode: 'Cash',
            vehicle_no: '',
            transporter_name: '',
            transporter_id: '',
            distance_km: '',
            items: [],
        });

        return {
            bills: [makeEmptyBill(1)],
            activeBillIndex: 0,
            searchQuery: '',
            dropdownOpen: false,
            highlightIndex: 0,
            errorMsg: '',
            submitting: false,
            homeState,
            allowNegativeStock,
            productsList,
            customersList,
            customersMap,
            customerModalOpen: false,
            savingCustomer: false,
            customerModalError: '',
            newCustomer: { name: '', phone: '', gstin: '', address: '' },

            init() {
                try {
                    const saved = localStorage.getItem(STORAGE_KEY);
                    if (saved) {
                        const parsed = JSON.parse(saved);
                        if (Array.isArray(parsed.bills) && parsed.bills.length > 0) {
                            this.bills = parsed.bills.slice(0, 3).map((b, i) => ({
                                ...makeEmptyBill(i + 1),
                                ...b,
                                customer_id: String(b.customer_id ?? ''),
                            }));
                            this.activeBillIndex = Math.min(parsed.activeBillIndex || 0, this.bills.length - 1);
                        }
                    }
                } catch (e) {}

                // Auto-clamp paid_amount when cart grandTotal decreases
                this.$watch('totals.grandTotal', (newTotal) => {
                    if (Number(this.activeBill.paid_amount) > newTotal) {
                        this.activeBill.paid_amount = newTotal;
                        this.persist();
                    }
                });

                this.$nextTick(() => this.focusSearch());
            },

            persist() {
                try {
                    localStorage.setItem(STORAGE_KEY, JSON.stringify({
                        bills: this.bills,
                        activeBillIndex: this.activeBillIndex,
                    }));
                } catch (e) {}
            },

            get activeBill() {
                return this.bills[this.activeBillIndex] || this.bills[0];
            },

            get isIntraState() {
                return (this.activeBill.place_of_supply_code || this.homeState) === this.homeState;
            },

            get filteredProducts() {
                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return [];
                return this.productsList.filter(p =>
                    (p.name && p.name.toLowerCase().includes(q)) ||
                    (p.sku && p.sku.toLowerCase().includes(q)) ||
                    (p.barcode && p.barcode.toLowerCase().includes(q)) ||
                    (p.hsn_code && p.hsn_code.toLowerCase().includes(q))
                ).slice(0, 20);
            },

            baseQtyFor(item) {
                const factor = (item.secondary_unit && item.unit_used === item.secondary_unit)
                    ? (Number(item.conversion_factor) || 1)
                    : 1;
                return Number(((Number(item.quantity) || 0) * factor).toFixed(3));
            },

            isShortStock(item) {
                return this.baseQtyFor(item) > Number(item.current_stock || 0);
            },

            get hasBlockingStockError() {
                if (this.allowNegativeStock) return false;
                return this.activeBill.items.some(item => this.isShortStock(item));
            },

            focusSearch() {
                this.$nextTick(() => {
                    if (this.$refs.searchInput) this.$refs.searchInput.focus();
                });
            },

            moveHighlight(step) {
                const len = this.filteredProducts.length;
                if (len === 0) return;
                this.dropdownOpen = true;
                this.highlightIndex = (this.highlightIndex + step + len) % len;
            },

            selectHighlighted() {
                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return;

                // Exact barcode / SKU match takes priority for rapid scanner billing
                const exact = this.productsList.find(p =>
                    (p.barcode && p.barcode.toLowerCase() === q) ||
                    (p.sku && p.sku.toLowerCase() === q)
                );
                if (exact) {
                    this.addProduct(exact);
                    return;
                }

                const matches = this.filteredProducts;
                if (matches.length > 0) {
                    const target = matches[this.highlightIndex] || matches[0];
                    this.addProduct(target);
                }
            },

            isLineTaxInclusive(item) {
                if (this.activeBill.billing_mode === 'wholesale') return false;
                return Boolean(item.is_tax_inclusive);
            },

            calcLine(item) {
                const qty = Math.max(0, Number(item.quantity) || 0);
                const rate = Math.max(0, Number(item.unit_price) || 0);
                const gstRate = Math.max(0, Number(item.gst_rate) || 0);
                const isInclusive = this.isLineTaxInclusive(item);
                const gross = this.round2(qty * rate);

                let taxable = 0, totalTax = 0;
                if (isInclusive && gstRate > 0) {
                    taxable = this.round2(gross / (1 + (gstRate / 100)));
                    totalTax = this.round2(gross - taxable);
                } else {
                    taxable = gross;
                    totalTax = this.round2(taxable * (gstRate / 100));
                }

                let cgst = 0, sgst = 0, igst = 0;
                if (this.isIntraState) {
                    cgst = this.round2(totalTax / 2);
                    sgst = this.round2(totalTax - cgst);
                } else {
                    igst = totalTax;
                }

                return {
                    taxable, cgst, sgst, igst, gstRate,
                    lineTotal: this.round2(taxable + cgst + sgst + igst),
                };
            },

            get totals() {
                let taxableTotal = 0, cgstTotal = 0, sgstTotal = 0, igstTotal = 0, maxGstRate = 0;

                for (const item of this.activeBill.items) {
                    const l = this.calcLine(item);
                    taxableTotal += l.taxable;
                    cgstTotal += l.cgst;
                    sgstTotal += l.sgst;
                    igstTotal += l.igst;
                    if (l.gstRate > maxGstRate) maxGstRate = l.gstRate;
                }

                const freight = Math.max(0, Number(this.activeBill.freight_loading_charges) || 0);
                if (freight > 0 && this.activeBill.apply_freight_gst && maxGstRate > 0) {
                    const freightTax = this.round2(freight * (maxGstRate / 100));
                    if (this.isIntraState) {
                        const fCgst = this.round2(freightTax / 2);
                        const fSgst = this.round2(freightTax - fCgst);
                        cgstTotal += fCgst;
                        sgstTotal += fSgst;
                    } else {
                        igstTotal += freightTax;
                    }
                }

                taxableTotal = this.round2(taxableTotal);
                cgstTotal = this.round2(cgstTotal);
                sgstTotal = this.round2(sgstTotal);
                igstTotal = this.round2(igstTotal);

                const rawGrandTotal = this.round2(taxableTotal + cgstTotal + sgstTotal + igstTotal + freight);
                const grandTotal = Math.round(rawGrandTotal);
                const roundOff = this.round2(grandTotal - rawGrandTotal);

                return { taxableTotal, cgstTotal, sgstTotal, igstTotal, freight, roundOff, grandTotal };
            },

            get balanceDue() {
                const paid = Math.max(0, Number(this.activeBill.paid_amount) || 0);
                return Math.max(0, this.round2(this.totals.grandTotal - paid));
            },

            get requiresEwayBill() {
                if (this.activeBill.doc_type !== 'tax_invoice') return false;
                const limit = this.isIntraState ? ewayIntraLimit : ewayInterLimit;
                return this.totals.grandTotal > limit;
            },

            round2(n) {
                const num = Number(n) || 0;
                const sign = num < 0 ? -1 : 1;
                return sign * Math.round((Math.abs(num) + Number.EPSILON) * 100) / 100;
            },

            clampPaidAmount() {
                let val = Number(this.activeBill.paid_amount);
                if (isNaN(val) || val < 0) {
                    this.activeBill.paid_amount = 0;
                } else if (val > this.totals.grandTotal) {
                    this.activeBill.paid_amount = this.totals.grandTotal;
                }
                this.persist();
            },

            onGstinInput() {
                const g = (this.activeBill.customer_gstin || '').toUpperCase().trim();
                this.activeBill.customer_gstin = g;
                if (g.length >= 2 && /^[0-9]{2}/.test(g)) {
                    this.activeBill.place_of_supply_code = g.substring(0, 2);
                }
                this.persist();
            },

            switchBill(idx) {
                this.activeBillIndex = idx;
                this.errorMsg = '';
                this.persist();
                this.focusSearch();
            },

            addHoldBill() {
                if (this.bills.length >= 3) return;
                if (this.activeBill.items.length === 0 && !this.activeBill.customer_id) {
                    this.errorMsg = 'Add at least one item or select a customer before holding this bill.';
                    return;
                }
                this.errorMsg = '';
                this.bills.push(makeEmptyBill(this.bills.length + 1));
                this.activeBillIndex = this.bills.length - 1;
                this.persist();
                this.focusSearch();
            },

            closeBill(idx) {
                if (this.bills.length <= 1) return;
                this.bills.splice(idx, 1);
                this.bills.forEach((b, i) => b.label = `Bill ${i + 1}`);
                this.activeBillIndex = Math.max(0, Math.min(this.activeBillIndex, this.bills.length - 1));
                this.persist();
            },

            setBillingMode(mode) {
                this.activeBill.billing_mode = mode;
                for (const item of this.activeBill.items) {
                    const factor = item.unit_used === item.secondary_unit ? (Number(item.conversion_factor) || 1) : 1;
                    const baseRate = mode === 'wholesale' ? Number(item.wholesale_price) : Number(item.retail_price);
                    item.unit_price = this.round2(baseRate * factor);
                }
                this.clampPaidAmount();
            },

            onCustomerChange() {
                const c = this.customersMap[this.activeBill.customer_id];
                if (c) {
                    this.activeBill.customer_name = c.name;
                    this.activeBill.customer_gstin = c.gstin || '';
                    this.activeBill.place_of_supply_code = c.state_code || this.homeState;
                } else {
                    this.activeBill.customer_name = 'Walk-in Customer';
                    this.activeBill.customer_gstin = '';
                    this.activeBill.place_of_supply_code = this.homeState;
                }
                this.persist();
            },

            openCustomerModal() {
                this.customerModalError = '';
                this.newCustomer = { name: '', phone: '', gstin: '', address: '' };
                this.customerModalOpen = true;
                this.$nextTick(() => {
                    if (this.$refs.quickCustomerName) this.$refs.quickCustomerName.focus();
                });
            },

            async saveQuickCustomer() {
                this.customerModalError = '';
                if (!this.newCustomer.name.trim()) {
                    this.customerModalError = 'Customer name is required.';
                    return;
                }

                this.savingCustomer = true;
                try {
                    const res = await fetch('{{ route('customers.quickStore') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            name: this.newCustomer.name.trim(),
                            phone: this.newCustomer.phone.trim() || null,
                            gstin: this.newCustomer.gstin.trim().toUpperCase() || null,
                            address: this.newCustomer.address.trim() || null,
                        }),
                    });

                    const data = await res.json();
                    if (!res.ok) {
                        this.customerModalError = data.message || 'Could not save customer.';
                        return;
                    }

                    const c = data.customer;
                    this.customersList.push(c);
                    this.customersMap[c.id] = c;

                    this.activeBill.customer_id = String(c.id);
                    this.onCustomerChange();
                    this.customerModalOpen = false;
                } catch (e) {
                    this.customerModalError = 'Network error while saving customer.';
                } finally {
                    this.savingCustomer = false;
                }
            },

            addProduct(prod) {
                let rowIdx = this.activeBill.items.findIndex(
                    i => i.product_id === prod.id && i.unit_used === prod.base_unit
                );

                if (rowIdx !== -1) {
                    this.activeBill.items[rowIdx].quantity = this.round2(Number(this.activeBill.items[rowIdx].quantity) + 1);
                } else {
                    const baseRate = this.activeBill.billing_mode === 'wholesale'
                        ? Number(prod.wholesale_price)
                        : Number(prod.retail_price);

                    this.activeBill.items.push({
                        uid: Date.now() + Math.random(),
                        product_id: prod.id,
                        name: prod.name,
                        hsn_code: prod.hsn_code,
                        gst_rate: Number(prod.gst_rate),
                        is_tax_inclusive: Boolean(prod.is_tax_inclusive),
                        base_unit: prod.base_unit,
                        secondary_unit: prod.secondary_unit || '',
                        conversion_factor: Number(prod.conversion_factor || 1),
                        current_stock: Number(prod.current_stock),
                        retail_price: Number(prod.retail_price),
                        wholesale_price: Number(prod.wholesale_price),
                        unit_used: prod.base_unit,
                        quantity: 1,
                        unit_price: baseRate,
                    });
                    rowIdx = this.activeBill.items.length - 1;
                }

                this.searchQuery = '';
                this.dropdownOpen = false;
                this.highlightIndex = 0;
                this.persist();

                this.$nextTick(() => {
                    const qtyEl = document.getElementById('qty-input-' + rowIdx);
                    if (qtyEl) {
                        qtyEl.focus();
                        qtyEl.select();
                    }
                });
            },

            onUnitChange(item) {
                const factor = item.unit_used === item.secondary_unit ? (Number(item.conversion_factor) || 1) : 1;
                const baseRate = this.activeBill.billing_mode === 'wholesale'
                    ? Number(item.wholesale_price)
                    : Number(item.retail_price);
                item.unit_price = this.round2(baseRate * factor);
                this.clampPaidAmount();
            },

            removeItem(idx) {
                this.activeBill.items.splice(idx, 1);
                this.clampPaidAmount();
            },

            fillFullPaid() {
                this.activeBill.paid_amount = this.totals.grandTotal;
                this.persist();
            },

            async submitBill() {
                this.errorMsg = '';
                if (this.activeBill.items.length === 0) {
                    this.errorMsg = 'Add at least one item before saving.';
                    return;
                }

                if (this.hasBlockingStockError) {
                    this.errorMsg = 'Insufficient stock for one or more items. Reduce the quantity or enable Allow Negative Stock in Settings.';
                    return;
                }

                if (this.activeBill.customer_id === '' && this.balanceDue > 0) {
                    this.errorMsg = "Walk-in customers cannot have a pending credit balance. Click 'Full Paid' or select/add a Customer for Khata credit.";
                    return;
                }

                this.clampPaidAmount();
                this.submitting = true;

                try {
                    const payload = {
                        doc_type: this.activeBill.doc_type,
                        billing_mode: this.activeBill.billing_mode,
                        customer_id: this.activeBill.customer_id || null,
                        customer_name: this.activeBill.customer_name || 'Walk-in Customer',
                        customer_gstin: this.activeBill.customer_gstin || null,
                        place_of_supply_code: this.activeBill.place_of_supply_code || this.homeState,
                        invoice_date: this.activeBill.invoice_date,
                        freight_loading_charges: Number(this.activeBill.freight_loading_charges) || 0,
                        apply_freight_gst: Boolean(this.activeBill.apply_freight_gst),
                        paid_amount: Number(this.activeBill.paid_amount) || 0,
                        payment_mode: this.activeBill.payment_mode,
                        vehicle_no: this.activeBill.vehicle_no || null,
                        transporter_name: this.activeBill.transporter_name || null,
                        transporter_id: this.activeBill.transporter_id || null,
                        distance_km: this.activeBill.distance_km ? Number(this.activeBill.distance_km) : null,
                        items: this.activeBill.items.map(i => ({
                            product_id: i.product_id,
                            unit_used: i.unit_used,
                            quantity: Number(i.quantity),
                            unit_price: Number(i.unit_price),
                            is_tax_inclusive: this.isLineTaxInclusive(i),
                        })),
                    };

                    const res = await fetch('{{ route('pos.store') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify(payload),
                    });

                    const data = await res.json();
                    if (!res.ok) {
                        this.errorMsg = data.message || 'Failed to save bill. Please check the entered values.';
                        return;
                    }

                    if (this.bills.length > 1) {
                        this.closeBill(this.activeBillIndex);
                    } else {
                        this.bills = [makeEmptyBill(1)];
                        this.activeBillIndex = 0;
                        this.persist();
                    }

                    if (data.print_url) {
                        window.open(data.print_url, '_blank');
                    }
                } catch (err) {
                    this.errorMsg = 'Network error while saving bill. Please try again.';
                } finally {
                    this.submitting = false;
                }
            }
        }
    }
</script>
@endsection