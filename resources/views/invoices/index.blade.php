@extends('layouts.app')

@section('title', 'Sales, Estimates & Credit Notes')

@section('content')
<div x-data="invoiceManager()" class="p-6 space-y-5">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Sales, Estimates &amp; Credit Notes</h1>
            <p class="text-sm text-slate-500">Manage GST tax invoices, convert delivery challans, print formats, and E-Way bills.</p>
        </div>
        <a href="{{ route('pos.create') }}"
           class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
            + New Billing / POS
        </a>
    </div>

    <!-- Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 overflow-x-auto">
        <a href="{{ route('invoices.index', ['tab' => 'tax_invoice']) }}"
           class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px whitespace-nowrap {{ $tab === 'tax_invoice' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Tax Invoices
        </a>
        <a href="{{ route('invoices.index', ['tab' => 'estimate']) }}"
           class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px whitespace-nowrap {{ $tab === 'estimate' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Estimates / Challans
        </a>
        @can('manage-credit-notes')
            <a href="{{ route('credit-notes.index') }}"
               class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px whitespace-nowrap border-transparent text-slate-500 hover:text-slate-700">
                Credit Notes (Returns)
            </a>
        @endcan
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
                        <th class="px-4 py-3 text-right">Print &amp; Actions</th>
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
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-xs font-mono text-emerald-700 font-semibold">{{ $inv->eway_bill_no }}</span>
                                            <button type="button"
                                                    @click="openEwayModal(
                                                        {{ $inv->id }},
                                                        @js($inv->invoice_no),
                                                        @js($inv->vehicle_no ?? ''),
                                                        @js($inv->eway_bill_no),
                                                        @js($inv->eway_valid_until ? $inv->eway_valid_until->format('Y-m-d\TH:i') : '')
                                                    )"
                                                    title="Edit E-Way Bill details"
                                                    class="p-0.5 rounded text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 transition">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/>
                                                </svg>
                                            </button>
                                        </div>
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
                                                        @click="openEwayModal(
                                                            {{ $inv->id }},
                                                            @js($inv->invoice_no),
                                                            @js($inv->vehicle_no ?? ''),
                                                            '',
                                                            ''
                                                        )"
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

                                    <!-- Receive Balance Payment Shortcut (₹ Pay) -->
                                    @if((float) $inv->balance_due > 0 && $inv->customer_id)
                                        <a href="{{ route('customers.khata', ['customer' => $inv->customer_id, 'invoice_id' => $inv->id]) }}"
                                           title="Receive Balance Payment in Khata"
                                           class="px-2 py-1 text-xs rounded bg-emerald-600 text-white font-semibold hover:bg-emerald-700 transition">
                                            ₹ Pay
                                        </a>
                                    @endif

                                    <!-- One-Click Sales Return / Credit Note Shortcut -->
                                    @can('manage-credit-notes')
                                        @if($tab === 'tax_invoice')
                                            <a href="{{ route('credit-notes.create', ['invoice' => $inv->id]) }}"
                                               title="Create Credit Note / Sales Return for {{ $inv->invoice_no }}"
                                               class="px-2 py-1 text-xs rounded bg-amber-50 border border-amber-300 text-amber-800 font-semibold hover:bg-amber-100 transition">
                                                Return
                                            </a>
                                        @endif
                                    @endcan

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
                            <td colspan="{{ $tab === 'tax_invoice' ? 9 : 8 }}" class="px-4 py-10 text-center text-slate-400">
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

    <!-- E-Way Bill Add / Edit Modal -->
    <div x-show="ewayModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="ewayModalOpen = false"
             class="bg-white rounded-xl shadow-xl w-full max-w-md p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">
                    <span x-text="activeEwayBillNo ? 'Edit E-Way Bill' : 'Save E-Way Bill'"></span> —
                    <span class="font-mono text-base" x-text="activeInvoiceNo"></span>
                </h3>
                <button type="button" @click="ewayModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
            </div>

            <form :action="'/invoices/' + activeInvoiceId + '/eway-details'" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">12-Digit E-Way Bill Number *</label>
                    <input type="text" name="eway_bill_no" x-model="activeEwayBillNo"
                           maxlength="12" minlength="12" pattern="[0-9]{12}" required
                           placeholder="e.g., 331000000001"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 font-mono text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Valid Until Date &amp; Time *</label>
                    <input type="datetime-local" name="eway_valid_until" x-model="activeEwayValidUntil" required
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
        activeEwayBillNo: '',
        activeEwayValidUntil: '',
        openEwayModal(id, invoiceNo, vehicleNo = '', ewayBillNo = '', ewayValidUntil = '') {
            this.activeInvoiceId = id;
            this.activeInvoiceNo = invoiceNo;
            this.activeVehicleNo = vehicleNo;
            this.activeEwayBillNo = ewayBillNo;
            this.activeEwayValidUntil = ewayValidUntil;
            this.ewayModalOpen = true;
        }
    }
}
</script>
@endsection