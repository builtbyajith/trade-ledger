@extends('layouts.app')

@section('title', 'Sales, Estimates & Credit Notes')

@section('content')
<div x-data="invoiceManager()" class="p-6 space-y-5">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Sales, Estimates & Credit Notes</h1>
            <p class="text-sm text-slate-500">Manage GST tax invoices, convert delivery challans, print formats, and E-Way bills.</p>
        </div>
        <a href="{{ route('pos.create') }}"
           class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
            + New Billing / POS
        </a>
    </div>

    <!-- Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200">
        <a href="{{ route('invoices.index', ['tab' => 'tax_invoice']) }}"
           class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px {{ $tab === 'tax_invoice' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Tax Invoices
        </a>
        <a href="{{ route('invoices.index', ['tab' => 'estimate']) }}"
           class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px {{ $tab === 'estimate' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Estimates / Challans
        </a>
        <a href="{{ route('credit-notes.index') }}"
           class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px border-transparent text-slate-500 hover:text-slate-700">
            Credit Notes (Returns)
        </a>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Doc No</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Mode</th>
                        <th class="px-4 py-3 text-right">Grand Total</th>
                        <th class="px-4 py-3 text-right">Balance Due</th>
                        <th class="px-4 py-3">Status</th>
                        @if($tab === 'tax_invoice')
                            <th class="px-4 py-3">E-Way Bill</th>
                        @endif
                        <th class="px-4 py-3 text-right">Print & Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($invoices as $inv)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-900">
                                {{ $inv->invoice_no }}
                                @if($inv->is_b2b)
                                    <span class="ml-1 px-1.5 py-0.5 text-[10px] rounded bg-indigo-50 text-indigo-700 font-sans">B2B</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $inv->invoice_date->format('d-m-Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $inv->customer_name }}</div>
                                @if($inv->customer_gstin)
                                    <div class="text-[11px] font-mono text-slate-500">{{ $inv->customer_gstin }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 capitalize text-slate-600">{{ $inv->billing_mode }}</td>
                            <td class="px-4 py-3 text-right font-mono font-semibold">₹{{ number_format($inv->grand_total, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono {{ $inv->balance_due > 0 ? 'text-rose-600 font-semibold' : 'text-slate-400' }}">
                                ₹{{ number_format($inv->balance_due, 2) }}
                            </td>
                            <td class="px-4 py-3">
                                @php
                                    $statusClass = match($inv->payment_status) {
                                        'paid' => 'bg-emerald-50 text-emerald-700',
                                        'partial' => 'bg-amber-50 text-amber-700',
                                        default => 'bg-rose-50 text-rose-700',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium capitalize {{ $statusClass }}">
                                    {{ $inv->payment_status }}
                                </span>
                            </td>

                            @if($tab === 'tax_invoice')
                                <td class="px-4 py-3">
                                    @if($inv->eway_bill_no)
                                        <div class="text-xs font-mono text-emerald-700 font-semibold">{{ $inv->eway_bill_no }}</div>
                                        @if($inv->eway_valid_until)
                                            <div class="text-[10px] text-slate-500">Valid: {{ $inv->eway_valid_until->format('d/m/y H:i') }}</div>
                                        @endif
                                    @elseif($inv->requires_eway_bill)
                                        <div class="flex flex-col gap-1 items-start">
                                            <span class="px-1.5 py-0.5 text-[10px] rounded bg-amber-100 text-amber-800 font-semibold">Required</span>
                                            <div class="flex gap-2 text-xs">
                                                <a href="{{ route('invoices.eway.json', $inv) }}"
                                                   class="text-indigo-600 hover:underline font-medium">JSON</a>
                                                <button type="button"
                                                        @click="openEwayModal({{ $inv->id }}, '{{ $inv->invoice_no }}', '{{ $inv->vehicle_no ?? '' }}')"
                                                        class="text-emerald-700 hover:underline font-medium">
                                                    Enter No
                                                </button>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">N/A</span>
                                    @endif
                                </td>
                            @endif

                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <!-- One-Click Print Switcher -->
                                    <a href="{{ route('print.show', ['invoice' => $inv, 'format' => 'a4']) }}" target="_blank"
                                       class="px-2 py-1 text-xs rounded border border-slate-200 hover:bg-slate-100">A4</a>
                                    <a href="{{ route('print.show', ['invoice' => $inv, 'format' => 'a5']) }}" target="_blank"
                                       class="px-2 py-1 text-xs rounded border border-slate-200 hover:bg-slate-100">A5</a>
                                    <a href="{{ route('print.show', ['invoice' => $inv, 'format' => 'thermal_80mm']) }}" target="_blank"
                                       class="px-2 py-1 text-xs rounded border border-slate-200 hover:bg-slate-100">80mm</a>
                                    <a href="{{ route('print.show', ['invoice' => $inv, 'format' => 'thermal_58mm']) }}" target="_blank"
                                       class="px-2 py-1 text-xs rounded border border-slate-200 hover:bg-slate-100">58mm</a>

                                    @if($tab === 'estimate' && ! $inv->is_converted)
                                        <form action="{{ route('estimates.convert', $inv) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Convert {{ $inv->invoice_no }} to a sequential GST Tax Invoice?')">
                                            @csrf
                                            <button type="submit"
                                                    class="px-2.5 py-1 text-xs rounded bg-indigo-600 text-white font-semibold hover:bg-indigo-700">
                                                Convert to GST Bill
                                            </button>
                                        </form>
                                    @elseif($tab === 'estimate' && $inv->is_converted)
                                        <span class="px-2 py-1 text-xs rounded bg-slate-100 text-slate-500">Converted</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-slate-400">
                                No {{ $tab === 'estimate' ? 'estimates' : 'tax invoices' }} found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100">
            {{ $invoices->links() }}
        </div>
    </div>

    <!-- E-Way Bill Modal -->
    <div x-show="ewayModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="ewayModalOpen = false"
             class="bg-white rounded-xl shadow-xl w-full max-w-md p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">
                    Save E-Way Bill — <span class="font-mono text-base" x-text="activeInvoiceNo"></span>
                </h3>
                <button type="button" @click="ewayModalOpen = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>

            <form :action="'/invoices/' + activeInvoiceId + '/eway-details'" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">12-Digit E-Way Bill Number *</label>
                    <input type="text" name="eway_bill_no" maxlength="12" minlength="12" pattern="[0-9]{12}" required
                           placeholder="e.g., 331000000001"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 font-mono text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Valid Until Date & Time *</label>
                    <input type="datetime-local" name="eway_valid_until" required
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Vehicle Number</label>
                    <input type="text" name="vehicle_no" x-model="activeVehicleNo" placeholder="TN 38 AB 1234"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 uppercase text-sm">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="ewayModalOpen = false"
                            class="px-4 py-2 text-sm rounded-lg border border-slate-300 hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 text-sm rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700">
                        Save E-Way Bill
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function invoiceManager() {
    return {
        ewayModalOpen: false,
        activeInvoiceId: null,
        activeInvoiceNo: '',
        activeVehicleNo: '',
        openEwayModal(id, invoiceNo, vehicleNo) {
            this.activeInvoiceId = id;
            this.activeInvoiceNo = invoiceNo;
            this.activeVehicleNo = vehicleNo;
            this.ewayModalOpen = true;
        }
    }
}
</script>
@endsection