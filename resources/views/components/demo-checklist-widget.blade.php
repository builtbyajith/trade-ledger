@php
    $categoryOptions = ['Pipes', 'Fittings', 'Tanks', 'Adhesives', 'Sanitaryware', 'Fasteners', 'Paints', 'Electricals'];
@endphp

<div x-data="demoChecklistWidget()"
     @open-demo-checklist.window="openDrawer()"
     x-cloak
     class="print:hidden">
    <!-- Backdrop -->
    <div x-show="open"
         x-transition.opacity
         @click="closeDrawer()"
         @keydown.escape.window="if (open) closeDrawer()"
         class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[1px]"></div>

    <!-- Slide-Over Drawer -->
    <aside x-show="open"
           x-transition:enter="transform transition ease-out duration-250"
           x-transition:enter-start="translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transform transition ease-in duration-200"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="translate-x-full"
           class="fixed inset-y-0 right-0 z-50 w-full max-w-xl bg-white shadow-2xl border-l border-slate-200 flex flex-col">

        <!-- Drawer Header -->
        <div class="px-5 py-4 bg-slate-900 text-white flex items-start justify-between gap-3 shrink-0">
            <div>
                <div class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-400 text-slate-950 mb-1.5">
                    Live Demo · Quick Setup Form
                </div>
                <h2 class="text-lg font-bold leading-tight">Setup &amp; Feedback Checklist</h2>
                <p class="text-xs text-slate-300 mt-0.5">
                    Share your printer, GST, and custom billing preferences. No GSTIN or bank details needed here.
                </p>
            </div>
            <button type="button" @click="closeDrawer()"
                    title="Close panel"
                    class="w-8 h-8 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white flex items-center justify-center text-xl leading-none">
                &times;
            </button>
        </div>

        <!-- Drawer Body -->
        <div class="flex-1 overflow-y-auto p-5">
            <!-- Success Confirmation State -->
            <div x-show="submitted" class="py-12 text-center space-y-4">
                <div class="mx-auto w-14 h-14 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-slate-900">Thank you! Your requirements &amp; feedback have been saved</h3>
                <p class="text-sm text-slate-600 max-w-sm mx-auto">
                    We will configure your printers, GST settings, invoice layout, and requested customizations before going live.
                </p>
                <div class="flex justify-center gap-2 pt-2">
                    <button type="button" @click="resetForm()"
                            class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">
                        Submit Another Response
                    </button>
                    <button type="button" @click="closeDrawer()"
                            class="px-5 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                        Back to Demo
                    </button>
                </div>
            </div>

            <!-- Form -->
            <form x-show="!submitted" @submit.prevent="submitForm()" class="space-y-5">
                <div x-show="errorMsg" x-cloak
                     class="px-3.5 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium"
                     x-text="errorMsg"></div>

                <!-- 1. Shop Contact Info -->
                <section class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1">
                        1. Shop Contact Info
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Shop Name</label>
                            <input type="text" x-model="form.shop_name" placeholder="e.g., Sri Murugan PVC & Hardware"
                                   class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Contact Person</label>
                            <input type="text" x-model="form.contact_person" placeholder="Owner / Manager Name"
                                   class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Phone / WhatsApp</label>
                            <input type="text" x-model="form.phone" placeholder="98422 00000"
                                   class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Preferred Invoice Prefix</label>
                            <input type="text" x-model="form.invoice_prefix" placeholder="PVC/26-27/"
                                   class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono uppercase">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Shop Address / Town</label>
                            <textarea x-model="form.address" rows="2" placeholder="Street, Town, District (optional)"
                                      class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm"></textarea>
                        </div>
                    </div>
                </section>

                <!-- 2. Billing & Stock Rules -->
                <section class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1">
                        2. Billing &amp; Stock Rules
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">GST Dealer Type</label>
                            <select x-model="form.gst_dealer_type" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-sm bg-white">
                                <option value="regular">Regular GST</option>
                                <option value="composition">Composition</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Retail Tax Mode</label>
                            <select x-model="form.retail_tax_mode" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-sm bg-white">
                                <option value="inclusive">Tax-Inclusive (MRP)</option>
                                <option value="exclusive">Tax-Exclusive (+GST)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Old Data Setup</label>
                            <select x-model="form.old_data_migration" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-sm bg-white">
                                <option value="fresh_start">Fresh Start</option>
                                <option value="excel_import">Import from Excel</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1 text-xs text-slate-700">
                        <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 bg-slate-50 cursor-pointer">
                            <input type="checkbox" x-model="form.allow_negative_stock" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>Allow Negative Stock Billing</span>
                        </label>
                        <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 bg-slate-50 cursor-pointer">
                            <input type="checkbox" x-model="form.need_estimates" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>Need Estimates / Delivery Challans</span>
                        </label>
                        <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 bg-slate-50 cursor-pointer sm:col-span-2">
                            <input type="checkbox" x-model="form.freight_gst_applicable" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>Apply GST on Freight / Loading Charges</span>
                        </label>
                    </div>
                </section>

                <!-- 3. E-Way Bill Preference -->
                <section class="space-y-2.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1">
                        3. Tamil Nadu E-Way Bill Preference
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        <label class="flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer"
                               :class="form.eway_tn_limit === '100000' ? 'border-emerald-500 bg-emerald-50/70' : 'border-slate-200 bg-white'">
                            <input type="radio" value="100000" x-model="form.eway_tn_limit" class="mt-0.5 text-emerald-600">
                            <span>
                                <strong class="block text-slate-900">Above ₹1,00,000</strong>
                                <span class="text-slate-500">Standard Tamil Nadu intra-state limit</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer"
                               :class="form.eway_tn_limit === '50000' ? 'border-emerald-500 bg-emerald-50/70' : 'border-slate-200 bg-white'">
                            <input type="radio" value="50000" x-model="form.eway_tn_limit" class="mt-0.5 text-emerald-600">
                            <span>
                                <strong class="block text-slate-900">Above ₹50,000</strong>
                                <span class="text-slate-500">Flag bills above ₹50k intra-state too</span>
                            </span>
                        </label>
                    </div>
                </section>

                <!-- 4. Printers, Scanner & Categories -->
                <section class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1">
                        4. Printers, Scanner &amp; Product Categories
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Wholesale Printer</label>
                            <select x-model="form.wholesale_printer" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                                <option value="a4">A4 Laser / Inkjet</option>
                                <option value="a5">A5 Landscape</option>
                                <option value="dot_matrix">Dot Matrix</option>
                                <option value="thermal_80mm">Thermal 80mm</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Retail Printer</label>
                            <select x-model="form.retail_printer" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                                <option value="thermal_80mm">Thermal 80mm</option>
                                <option value="thermal_58mm">Thermal 58mm</option>
                                <option value="a4">A4 Sheet</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Barcode Label Printer</label>
                            <select x-model="form.label_printer" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                                <option value="a4_sticker_sheet">A4 Sticker Sheet</option>
                                <option value="thermal_50x25">Thermal 50×25mm</option>
                                <option value="thermal_38x25_2up">Thermal 38×25mm (2-up)</option>
                                <option value="none">Not Needed</option>
                            </select>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="form.has_barcode_scanner" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>We already have a USB / Wireless Barcode Scanner</span>
                    </label>

                    <div>
                        <div class="text-xs font-medium text-slate-700 mb-1.5">Product Categories You Sell</div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($categoryOptions as $cat)
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border border-slate-200 bg-white text-xs text-slate-700 cursor-pointer hover:border-emerald-400">
                                    <input type="checkbox" value="{{ $cat }}" x-model="form.product_categories"
                                           class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    <span>{{ $cat }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </section>

                <!-- 5. Requested Changes & Free Notes -->
                <section class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1">
                        5. Requested Changes &amp; Customizations
                    </h3>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Invoice / Print Layout Changes</label>
                            <textarea x-model="form.print_layout_changes" rows="2"
                                      placeholder="e.g., Add shop logo, Tamil terms, different font size, QR code placement..."
                                      class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm"></textarea>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Extra Fields Needed</label>
                                <textarea x-model="form.extra_fields_needed" rows="2"
                                          placeholder="e.g., Plumber commission, brand, batch no, site name..."
                                          class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Custom Reports Needed</label>
                                <textarea x-model="form.custom_reports_needed" rows="2"
                                          placeholder="e.g., Day book, HSN summary, staff-wise sales..."
                                          class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm"></textarea>
                            </div>
                        </div>
                        <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200">
                            <label class="block text-xs font-bold text-amber-900 mb-1">
                                Any Other Requirements / Free Notes
                            </label>
                            <textarea x-model="form.additional_notes" rows="3"
                                      placeholder="Type any general suggestions, extra requirements, custom workflows, or questions from your demo..."
                                      class="w-full border border-amber-300 bg-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400"></textarea>
                        </div>
                    </div>
                </section>

                <!-- Footer Submit Bar -->
                <div class="pt-2 pb-2 flex items-center justify-between gap-3 border-t border-slate-200">
                    <span class="text-[11px] text-slate-400 truncate max-w-[200px]" :title="form.submitted_from_url">
                        Saved from current page URL
                    </span>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="closeDrawer()"
                                class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">
                            Cancel
                        </button>
                        <button type="submit" :disabled="saving"
                                class="px-5 py-2 rounded-lg bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-700 disabled:opacity-50 cursor-pointer">
                            <span x-show="!saving">Save Checklist</span>
                            <span x-show="saving" x-cloak>Saving...</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </aside>
</div>

<script>
function demoChecklistWidget() {
    const defaultForm = () => ({
        shop_name: '',
        contact_person: '',
        phone: '',
        address: '',
        gst_dealer_type: 'regular',
        invoice_prefix: 'PVC/26-27/',
        retail_tax_mode: 'inclusive',
        allow_negative_stock: false,
        need_estimates: true,
        freight_gst_applicable: true,
        eway_tn_limit: '100000',
        wholesale_printer: 'a4',
        retail_printer: 'thermal_80mm',
        label_printer: 'a4_sticker_sheet',
        has_barcode_scanner: false,
        product_categories: ['Pipes', 'Fittings', 'Tanks', 'Sanitaryware'],
        print_layout_changes: '',
        extra_fields_needed: '',
        custom_reports_needed: '',
        additional_notes: '',
        old_data_migration: 'fresh_start',
        submitted_from_url: window.location.href,
    });

    return {
        open: false,
        saving: false,
        submitted: false,
        errorMsg: '',
        form: defaultForm(),

        openDrawer() {
            this.errorMsg = '';
            this.form.submitted_from_url = window.location.href;
            this.open = true;
        },

        closeDrawer() {
            this.open = false;
        },

        resetForm() {
            this.form = defaultForm();
            this.submitted = false;
            this.errorMsg = '';
        },

        async submitForm() {
            this.errorMsg = '';
            this.saving = true;
            this.form.submitted_from_url = window.location.href;

            try {
                const res = await fetch('{{ route('demo-feedback.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify(this.form),
                });

                const data = await res.json();
                if (!res.ok) {
                    this.errorMsg = data.message || 'Please check the form values and try again.';
                    return;
                }

                this.submitted = true;
            } catch (e) {
                this.errorMsg = 'Network error while saving your feedback. Please try again.';
            } finally {
                this.saving = false;
            }
        },
    };
}
</script>
