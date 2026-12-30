@extends('layouts.app')

@section('title', 'Shop & Printer Settings')

@section('content')
<div x-data="{ intraUse50k: {{ old('eway_intra_use_50k', $settings->eway_intra_use_50k) ? 'true' : 'false' }} }" class="p-6 space-y-6 max-w-5xl">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Shop, GST & Printer Settings</h1>
            <p class="text-sm text-slate-500">Configure your business GSTIN, Tamil Nadu / Inter-state E-Way Bill limits, and default printer formats.</p>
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

    <form action="{{ route('settings.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- 1. Shop & GST Identity -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="font-semibold text-slate-900">1. Shop & GST Details</h2>
                <p class="text-xs text-slate-500">Displayed on GST Tax Invoices, Estimates, Thermal Receipts, and NIC E-Way Bill JSON exports.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Shop / Business Name *</label>
                    <input type="text" name="shop_name" value="{{ old('shop_name', $settings->shop_name) }}" required
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Shop GSTIN (15 characters)</label>
                    <input type="text" name="gstin" value="{{ old('gstin', $settings->gstin) }}" maxlength="15"
                        placeholder="33AAAAA0000A1Z5"
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm uppercase font-mono">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Home State (Place of Supply Default) *</label>
                    <select name="state_code" required
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                        @foreach($states as $state)
                            <option value="{{ $state->code }}"
                                {{ old('state_code', $settings->state_code) === $state->code ? 'selected' : '' }}>
                                {{ $state->code }} — {{ $state->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Phone Number *</label>
                    <input type="text" name="phone" value="{{ old('phone', $settings->phone) }}" required
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Full Shop Address *</label>
                    <textarea name="address" rows="2" required
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">{{ old('address', $settings->address) }}</textarea>
                </div>
            </div>
        </div>

        <!-- 2. Bank & UPI Details -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="font-semibold text-slate-900">2. Bank & UPI Details</h2>
                <p class="text-xs text-slate-500">Printed at the bottom of A4 and A5 wholesale GST Tax Invoices for NEFT/RTGS/UPI payments.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Bank Name</label>
                    <input type="text" name="bank_name" value="{{ old('bank_name', $settings->bank_name) }}"
                        placeholder="e.g., State Bank of India"
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Account Number</label>
                    <input type="text" name="account_no" value="{{ old('account_no', $settings->account_no) }}"
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">IFSC Code</label>
                    <input type="text" name="ifsc_code" value="{{ old('ifsc_code', $settings->ifsc_code) }}"
                        placeholder="SBIN0000001"
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm uppercase font-mono">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">UPI ID</label>
                    <input type="text" name="upi_id" value="{{ old('upi_id', $settings->upi_id) }}"
                        placeholder="shopname@sbi"
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                </div>
            </div>
        </div>

        <!-- 3. E-Way Bill Compliance Thresholds -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="font-semibold text-slate-900">3. E-Way Bill Thresholds</h2>
                <p class="text-xs text-slate-500">
                    When a GST Tax Invoice exceeds these amounts, the POS prompts for Vehicle Number / Transporter details and flags the invoice for E-Way Bill JSON export.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Inter-State Limit (₹) *</label>
                    <input type="number" step="0.01" min="0" name="eway_inter_state_limit"
                        value="{{ old('eway_inter_state_limit', $settings->eway_inter_state_limit) }}" required
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    <p class="text-[11px] text-slate-500 mt-1">Default: ₹50,000.00 for supplies outside {{ $settings->state_name }}.</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Intra-State Limit (₹) *</label>
                    <input type="number" step="0.01" min="0" name="eway_intra_state_limit"
                        value="{{ old('eway_intra_state_limit', $settings->eway_intra_state_limit) }}" required
                        :class="intraUse50k ? 'bg-slate-100 text-slate-500' : 'bg-white'"
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    <p class="text-[11px] text-slate-500 mt-1">Default: ₹1,00,000.00 for supplies within Tamil Nadu (33).</p>
                </div>
            </div>

            <label class="inline-flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer pt-1">
                <input type="checkbox" name="eway_intra_use_50k" value="1" x-model="intraUse50k"
                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>Override Intra-State threshold and flag bills above <strong>₹50,000</strong></span>
            </label>
        </div>

        <!-- 4. Adaptive Multi-Printer Profiles -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="font-semibold text-slate-900">4. Multi-Printer & Barcode Label Defaults</h2>
                <p class="text-xs text-slate-500">
                    The print router selects these formats automatically based on whether the bill is Retail or Wholesale. You can still switch formats manually on any invoice.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Default Retail Print Format *</label>
                    <select name="default_retail_format" required
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                        @foreach([
                            'thermal_80mm' => 'Thermal Roll 80mm',
                            'thermal_58mm' => 'Thermal Roll 58mm',
                            'a4' => 'A4 Portrait (Full GST)',
                            'a5' => 'A5 Landscape (Compact)',
                        ] as $val => $label)
                            <option value="{{ $val }}" {{ old('default_retail_format', $settings->default_retail_format) === $val ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Default Wholesale Print Format *</label>
                    <select name="default_wholesale_format" required
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                        @foreach([
                            'a4' => 'A4 Portrait (Full GST)',
                            'a5' => 'A5 Landscape (Compact)',
                            'thermal_80mm' => 'Thermal Roll 80mm',
                        ] as $val => $label)
                            <option value="{{ $val }}" {{ old('default_wholesale_format', $settings->default_wholesale_format) === $val ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Default Barcode Label Format *</label>
                    <select name="label_format" required
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                        @foreach([
                            'thermal_50x25' => 'Thermal Label 50×25mm (1-up)',
                            'thermal_38x25_2up' => 'Thermal Label 38×25mm (2-up)',
                            'a4_sticker_sheet' => 'A4 Sticker Sheet (4 columns)',
                        ] as $val => $label)
                            <option value="{{ $val }}" {{ old('label_format', $settings->label_format) === $val ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <label class="inline-flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer pt-1">
                <input type="checkbox" name="auto_print_on_save" value="1"
                    {{ old('auto_print_on_save', $settings->auto_print_on_save) ? 'checked' : '' }}
                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>Automatically open print dialog (<code>window.print()</code>) after saving a bill in POS</span>
            </label>
        </div>

        <!-- Inventory / Billing Rule: Allow Negative Stock -->
        <div class="pt-4 border-t border-slate-200 flex items-start justify-between gap-4">
            <div>
                <label for="allow_negative_stock" class="block text-sm font-semibold text-slate-900">
                    Allow Negative Stock Billing
                </label>
                <p class="text-xs text-slate-500 mt-0.5">
                    When disabled, billing is blocked if item stock is insufficient. When enabled, cashiers see a warning but can still complete urgent bills.
                </p>
            </div>

            <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-0.5">
                <input type="hidden" name="allow_negative_stock" value="0">
                <input type="checkbox"
                    id="allow_negative_stock"
                    name="allow_negative_stock"
                    value="1"
                    @checked(old('allow_negative_stock', $settings->allow_negative_stock))
                    class="sr-only peer">
                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-indigo-500 rounded-full peer
                            peer-checked:after:translate-x-full peer-checked:after:border-white after:content-['']
                            after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border
                            after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
            </label>
        </div>

        <!-- Submit -->
        <div class="flex justify-end">
            <button type="submit"
                class="px-6 py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                Save Settings
            </button>
        </div>
    </form>
</div>
@endsection