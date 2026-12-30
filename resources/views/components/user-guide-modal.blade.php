<div x-data="{
        open: false,
        tab: 'flow',
     }"
     @open-user-guide.window="open = true"
     @keydown.escape.window="if (open) open = false"
     x-cloak
     class="print:hidden">

    <!-- Backdrop -->
    <div x-show="open"
         x-transition.opacity
         @click="open = false"
         class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-[1px]"></div>

    <!-- Modal Shell -->
    <div x-show="open"
         x-transition.opacity.scale.95
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6 pointer-events-none">
        <div @click.stop
             class="pointer-events-auto w-full max-w-4xl max-h-[88vh] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">

            <!-- Header -->
            <div class="px-5 py-4 bg-slate-900 text-white flex items-start justify-between gap-3 shrink-0">
                <div>
                    <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[10px] font-bold uppercase tracking-wider mb-1">
                        Software Workflow &amp; User Manual
                    </div>
                    <h2 class="text-lg sm:text-xl font-bold leading-tight">How HardLedger Works</h2>
                    <p class="text-xs text-slate-300 mt-0.5">Simple step-by-step guide for daily shop billing, GST, E-Way bills, Khata, and printers.</p>
                </div>
                <button type="button"
                        @click="open = false"
                        aria-label="Close user guide"
                        class="w-8 h-8 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white flex items-center justify-center text-xl leading-none cursor-pointer">
                    &times;
                </button>
            </div>

            <!-- Tabs -->
            <div class="px-4 pt-2 bg-slate-50 border-b border-slate-200 flex items-center gap-1 overflow-x-auto shrink-0">
                @php
                    $guideTabs = [
                        'flow' => '1. Business Flow',
                        'pos' => '2. POS & Billing',
                        'gst' => '3. E-Way & GST Filing',
                        'stock' => '4. Stock & Purchases',
                        'khata' => '5. Khata & Returns',
                        'printers' => '6. Printers & Offline',
                    ];
                @endphp
                @foreach($guideTabs as $key => $label)
                    <button type="button"
                            @click="tab = '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'border-emerald-600 text-emerald-700 bg-white font-bold' : 'border-transparent text-slate-600 hover:text-slate-900'"
                            class="px-3 py-2 text-xs whitespace-nowrap border-b-2 -mb-px rounded-t-lg transition cursor-pointer">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <!-- Scrollable Body -->
            <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-5 text-sm text-slate-700 leading-relaxed">

                <!-- Tab 1: End-to-End Business Flow -->
                <div x-show="tab === 'flow'" class="space-y-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">End-to-End Shop Workflow</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Follow these 6 simple steps from opening stock to monthly CA GST filing.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-1.5">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-900 text-white text-xs font-bold">1</span>
                            <h4 class="font-bold text-slate-900 text-sm">Add Products &amp; Suppliers</h4>
                            <p class="text-xs text-slate-600">Create dynamic categories (Pipes, Fittings, Tanks, Sanitaryware), set HSN &amp; GST%, base/bulk units (e.g. 1 Bundle = 10 Lengths), and save suppliers.</p>
                        </div>

                        <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/60 space-y-1.5">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-600 text-white text-xs font-bold">2</span>
                            <h4 class="font-bold text-slate-900 text-sm">Purchase Stock-In &amp; Pricing</h4>
                            <p class="text-xs text-slate-600">Record supplier bills to increase stock, log transit-damaged items separately, build GSTR-2B ITC, and adjust Retail/Wholesale selling prices inline.</p>
                        </div>

                        <div class="p-4 rounded-xl border border-indigo-200 bg-indigo-50/60 space-y-1.5">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-indigo-600 text-white text-xs font-bold">3</span>
                            <h4 class="font-bold text-slate-900 text-sm">Counter POS Billing</h4>
                            <p class="text-xs text-slate-600">Scan barcodes or search by name/SKU. Switch between <strong>Retail</strong> (MRP Incl.), <strong>Wholesale</strong> (+GST Excl.), or <strong>Estimate / Challan</strong>. Hold up to 3 bills.</p>
                        </div>

                        <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/60 space-y-1.5">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-amber-500 text-slate-950 text-xs font-bold">4</span>
                            <h4 class="font-bold text-slate-900 text-sm">E-Way Bill Compliance</h4>
                            <p class="text-xs text-slate-600">Auto-flags bills above <strong>₹1,00,000</strong> (within Tamil Nadu) or <strong>₹50,000</strong> (outside TN). Download NIC <code>.json</code> and save the 12-digit E-Way number.</p>
                        </div>

                        <div class="p-4 rounded-xl border border-sky-200 bg-sky-50/60 space-y-1.5">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-sky-600 text-white text-xs font-bold">5</span>
                            <h4 class="font-bold text-slate-900 text-sm">Khata Collections &amp; Returns</h4>
                            <p class="text-xs text-slate-600">Accept partial or lump-sum payments (FIFO allocated to oldest unpaid bills) and issue GST <strong>Credit Notes</strong> for returned pipes/fittings.</p>
                        </div>

                        <div class="p-4 rounded-xl border border-rose-200 bg-rose-50/60 space-y-1.5">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-rose-600 text-white text-xs font-bold">6</span>
                            <h4 class="font-bold text-slate-900 text-sm">Monthly CA GST Export</h4>
                            <p class="text-xs text-slate-600">Download <strong>GSTR-1 CSV</strong> (Sales + B2B CDNR Credit Notes) and <strong>GSTR-2B ITC CSV</strong> (Purchases minus Debit Notes) in one click.</p>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-900 text-slate-200 text-xs flex flex-wrap items-center justify-center gap-2 font-mono">
                        <span class="px-2 py-1 rounded bg-slate-800 text-white">1. Master</span>
                        <span class="text-emerald-400">&rarr;</span>
                        <span class="px-2 py-1 rounded bg-slate-800 text-white">2. Purchase</span>
                        <span class="text-emerald-400">&rarr;</span>
                        <span class="px-2 py-1 rounded bg-slate-800 text-white">3. POS Bill</span>
                        <span class="text-emerald-400">&rarr;</span>
                        <span class="px-2 py-1 rounded bg-slate-800 text-white">4. E-Way JSON</span>
                        <span class="text-emerald-400">&rarr;</span>
                        <span class="px-2 py-1 rounded bg-slate-800 text-white">5. Khata / CN</span>
                        <span class="text-emerald-400">&rarr;</span>
                        <span class="px-2 py-1 rounded bg-emerald-600 text-white font-bold">6. GSTR Export</span>
                    </div>
                </div>

                <!-- Tab 2: Counter POS & Billing -->
                <div x-show="tab === 'pos'" x-cloak class="space-y-4">
                    <h3 class="text-base font-bold text-slate-900">Counter POS &amp; Billing Guide</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Retail vs. Wholesale Tax Modes</h4>
                            <p><strong>Retail Mode:</strong> Respects each product's <em>Tax-Inclusive MRP</em> flag—tax is back-calculated cleanly out of the MRP.</p>
                            <p><strong>Wholesale Mode:</strong> Always <em>Tax-Exclusive (+GST)</em>—uses Wholesale Price and adds GST on top.</p>
                        </div>
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Tamil Nadu (33) vs. Inter-State GST</h4>
                            <p><strong>Intra-State (33):</strong> Automatically splits tax 50/50 into <strong>CGST + SGST</strong> (odd paisa reconciled safely).</p>
                            <p><strong>Inter-State (≠ 33):</strong> Automatically charges full <strong>IGST</strong>. Entering a buyer's GSTIN auto-sets the Place of Supply state.</p>
                        </div>
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Base Unit vs. Bulk Unit Selling</h4>
                            <p>Sell loose items in Base Unit (<code>Piece</code>, <code>Feet</code>, <code>Kg</code>) or switch to Secondary Unit (<code>Length</code>, <code>Bundle</code>, <code>Box</code>, <code>Bag</code>). Stock is always deducted accurately in the Base Unit with 3-decimal precision.</p>
                        </div>
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Hold Bills, Walk-In Rule &amp; Estimates</h4>
                            <p>Use <strong>+ Hold Bill</strong> to park up to 3 active customer carts simultaneously. <strong>Walk-in customers</strong> must pay in full (cannot leave unpaid credit); select or quick-add a Customer for <em>Khata</em> credit. <strong>Estimates / Challans</strong> convert to sequential GST Tax Invoices in one click without double-deducting stock.</p>
                        </div>
                    </div>
                </div>

                <!-- Tab 3: E-Way Bill & Monthly GST Filing -->
                <div x-show="tab === 'gst'" x-cloak class="space-y-4">
                    <h3 class="text-base font-bold text-slate-900">E-Way Bill &amp; Monthly GST Filing</h3>
                    <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/70 text-xs space-y-1">
                        <div class="font-bold text-amber-900">Automatic E-Way Bill Triggers</div>
                        <p>• <strong>Inside Tamil Nadu (State 33):</strong> Bills exceeding <strong>₹1,00,000</strong> (can be switched to ₹50,000 inside Shop Settings).</p>
                        <p>• <strong>Outside Tamil Nadu (Inter-State):</strong> Bills exceeding <strong>₹50,000</strong>.</p>
                    </div>
                    <ol class="list-decimal list-inside space-y-2 text-xs text-slate-700">
                        <li>When a bill crosses the limit in POS, enter the <strong>Vehicle Number</strong>, <strong>Transporter Name/ID</strong>, and <strong>Distance (km)</strong>.</li>
                        <li>Open <strong>Sales, Estimates &amp; CN</strong> → click <strong>JSON</strong> on the invoice to download the official NIC v1.0.04 <code>.json</code> file.</li>
                        <li>Upload that JSON on the government portal (<code>ewaybillgst.gov.in</code>) to generate the <strong>12-digit E-Way Bill Number</strong>.</li>
                        <li>Click <strong>Enter No</strong> on the invoice row to save the 12-digit number and validity date—it now prints automatically on A4/A5/Thermal invoices.</li>
                        <li>At month-end, open <strong>GST Reports &amp; Exports</strong> (Owner only), pick the date range, and download <strong>GSTR-1 CSV</strong> (includes B2B <code>CDNR</code> Credit Notes) and <strong>GSTR-2B ITC CSV</strong> (net of Vendor Damage Debit Notes) for your CA.</li>
                    </ol>
                </div>

                <!-- Tab 4: Stock, Purchases & Vendor Damage -->
                <div x-show="tab === 'stock'" x-cloak class="space-y-4">
                    <h3 class="text-base font-bold text-slate-900">Stock, Purchases &amp; Vendor Damage</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Supplier Invoice &amp; Stock-In</h4>
                            <p>Record supplier bills in <strong>Purchases</strong>. Tax/ITC is computed on the billed supplier quantity while only accepted (undamaged) quantity enters sellable inventory.</p>
                        </div>
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Inline Selling Price Updates</h4>
                            <p>If a supplier's purchase cost changes, the row highlights in amber. You can update Retail and Wholesale selling prices directly on the purchase screen while viewing live margin percentages. History is logged automatically.</p>
                        </div>
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Damaged Goods &amp; Debit Notes</h4>
                            <p>Enter <strong>Damaged Qty</strong> while unloading, or later open a saved purchase and click <strong>Return Damaged to Vendor</strong> to issue a sequential Debit Note (<code>DN/26-27/XXXX</code>), reducing stock, payable balance, and GSTR-2B ITC.</p>
                        </div>
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Warehouse Breakage &amp; Negative Stock</h4>
                            <p>Owners can log breakage, internal use, or physical audit corrections inside <strong>Stock Ledger</strong>. The <em>Allow Negative Stock</em> toggle in Shop Settings controls whether billing below zero is blocked or allowed with an audit warning.</p>
                        </div>
                    </div>
                </div>

                <!-- Tab 5: Khata Credit Ledger & Sales Returns -->
                <div x-show="tab === 'khata'" x-cloak class="space-y-4">
                    <h3 class="text-base font-bold text-slate-900">Khata Credit Ledger &amp; Sales Returns</h3>
                    <div class="space-y-3 text-xs">
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Partial &amp; Lump-Sum Payments (FIFO)</h4>
                            <p>Open any Customer's <strong>Khata</strong> (or click <strong>₹ Collect</strong> on the Dashboard) and record payments via <strong>Cash</strong>, <strong>UPI</strong>, <strong>NEFT/RTGS</strong>, or <strong>Cheque</strong>. Lump-sum receipts automatically settle the oldest unpaid tax invoices first.</p>
                        </div>
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Printable A4 Account Statements</h4>
                            <p>Both Customer Khata and Supplier Payable Ledger offer one-click <strong>Print A4 Statement</strong> views showing chronological debits, credits, returns, and running closing balance.</p>
                        </div>
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">GST Credit Notes (Sales Returns)</h4>
                            <p>Original tax invoices are never edited or deleted. For returned pipes/fittings, Owners click <strong>Return</strong> on the invoice to issue a sequential <strong>Credit Note</strong> (<code>CN/26-27/XXXX</code>). Quantities are strictly capped to remaining returnable qty, stock is restored, proportional GST is reversed, and GSTR-1 updates automatically.</p>
                        </div>
                    </div>
                </div>

                <!-- Tab 6: Printers, Barcodes & Offline Safety -->
                <div x-show="tab === 'printers'" x-cloak class="space-y-4">
                    <h3 class="text-base font-bold text-slate-900">Printers, Barcodes &amp; Offline Safety</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Adaptive Multi-Printer Support</h4>
                            <p>Configure default formats in <strong>Shop &amp; Printer Settings</strong> (e.g., <strong>80mm/58mm Thermal</strong> for Retail, <strong>A4/A5</strong> for Wholesale). You can still switch formats on any invoice before printing.</p>
                        </div>
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Offline Code-128 Barcode Stickers</h4>
                            <p>Generate scannable SVG barcode labels directly from <strong>Products</strong> or a <strong>Purchase Bill</strong> in <strong>50×25mm (1-up)</strong>, <strong>38×25mm (2-up)</strong>, or <strong>A4 Sticker Sheet (4-column)</strong> layouts—zero internet required.</p>
                        </div>
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">Owner vs. Staff Permissions</h4>
                            <p><strong>Staff</strong> can run POS billing, print bills/labels, manage customers, and collect payments. Purchase prices, gross profit, suppliers, purchases, credit notes, GST reports, stock adjustments, and settings are strictly <strong>Owner-only (403 blocked)</strong>.</p>
                        </div>
                        <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                            <h4 class="font-bold text-slate-900">100% Offline Operation &amp; Backups</h4>
                            <p>All CSS, Alpine.js, Chart.js graphs, and barcodes are bundled locally—no external CDNs. Take a daily database dump/backup of <code>trade_ledger</code> to a USB drive or secondary folder for disaster safety.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2 shrink-0">
                <span class="text-[11px] text-slate-500">Tip: Press <kbd class="px-1.5 py-0.5 rounded bg-white border border-slate-300 font-mono text-[10px]">Esc</kbd> anytime to close this guide.</span>
                <button type="button" @click="open = false"
                        class="px-4 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 cursor-pointer">
                    Got It, Close Guide
                </button>
            </div>
        </div>
    </div>
</div>
