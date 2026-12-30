@extends('layouts.app')

@section('title', 'Client Demo Feedback')

@section('content')
<div x-data="{ detailOpen: false, active: null }" class="p-6 space-y-5">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Client Demo Feedback &amp; Checklists</h1>
            <p class="text-sm text-slate-500">All setup preferences, printer selections, and customization notes submitted via the floating demo widget.</p>
        </div>
        <a href="{{ route('demo-feedback.export') }}"
           class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
            Export CSV
        </a>
    </div>

    <!-- Submissions Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Shop / Contact</th>
                        <th class="px-4 py-3">GST &amp; Prefix</th>
                        <th class="px-4 py-3">Printers (WS / Ret / Label)</th>
                        <th class="px-4 py-3">E-Way (TN)</th>
                        <th class="px-4 py-3">Migration</th>
                        <th class="px-4 py-3 text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($feedbacks as $fb)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono text-xs text-slate-600 whitespace-nowrap">
                                {{ $fb->created_at?->format('d-m-Y H:i') }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $fb->shop_name ?: 'Unnamed Shop' }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $fb->contact_person ?: '—' }}
                                    @if($fb->phone) · <span class="font-mono">{{ $fb->phone }}</span> @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <span class="capitalize font-medium text-slate-800">{{ $fb->gst_dealer_type }}</span>
                                <span class="text-slate-400">·</span>
                                <span class="capitalize text-slate-600">{{ $fb->retail_tax_mode }}</span>
                                <div class="font-mono text-[11px] text-slate-500">{{ $fb->invoice_prefix }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-700">
                                {{ strtoupper($fb->wholesale_printer) }} / {{ strtoupper($fb->retail_printer) }} / {{ $fb->label_printer }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-700">
                                &gt; ₹{{ number_format((int) $fb->eway_tn_limit) }}
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <span class="px-2 py-0.5 rounded-full {{ $fb->old_data_migration === 'excel_import' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $fb->old_data_migration === 'excel_import' ? 'Excel Import' : 'Fresh Start' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button type="button"
                                        @click="active = @js($fb); detailOpen = true"
                                        class="px-3 py-1 rounded border border-indigo-200 bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100">
                                    View Full
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-slate-400">
                                No client feedback submissions yet. Click the floating <strong>Setup &amp; Feedback Checklist</strong> button to test it.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">
            {{ $feedbacks->links() }}
        </div>
    </div>

    <!-- Detail Modal -->
    <div x-show="detailOpen" x-cloak @keydown.escape.window="detailOpen = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="detailOpen = false"
             class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between shrink-0">
                <div>
                    <h3 class="font-bold text-base" x-text="active?.shop_name || 'Unnamed Shop'"></h3>
                    <div class="text-xs text-slate-300" x-text="(active?.contact_person || '—') + (active?.phone ? ' · ' + active.phone : '')"></div>
                </div>
                <button type="button" @click="detailOpen = false" class="text-slate-300 hover:text-white text-xl leading-none">&times;</button>
            </div>

            <div class="p-5 overflow-y-auto space-y-4 text-sm" x-show="active">
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">GST Dealer</div>
                        <div class="font-semibold capitalize" x-text="active?.gst_dealer_type"></div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">Retail Tax Mode</div>
                        <div class="font-semibold capitalize" x-text="active?.retail_tax_mode"></div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">Invoice Prefix</div>
                        <div class="font-mono font-semibold" x-text="active?.invoice_prefix"></div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">Allow Negative Stock</div>
                        <div class="font-semibold" x-text="active?.allow_negative_stock ? 'Yes' : 'No'"></div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">Need Estimates</div>
                        <div class="font-semibold" x-text="active?.need_estimates ? 'Yes' : 'No'"></div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">Freight GST</div>
                        <div class="font-semibold" x-text="active?.freight_gst_applicable ? 'Yes' : 'No'"></div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">Wholesale Printer</div>
                        <div class="font-mono font-semibold uppercase" x-text="active?.wholesale_printer"></div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">Retail Printer</div>
                        <div class="font-mono font-semibold uppercase" x-text="active?.retail_printer"></div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">Label / Scanner</div>
                        <div class="font-semibold" x-text="(active?.label_printer || 'none') + (active?.has_barcode_scanner ? ' · Has Scanner' : '')"></div>
                    </div>
                </div>

                <div>
                    <div class="text-xs font-bold text-slate-500 uppercase mb-1">Categories</div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="cat in (active?.product_categories || [])" :key="cat">
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium" x-text="cat"></span>
                        </template>
                        <span x-show="!(active?.product_categories || []).length" class="text-xs text-slate-400">None selected</span>
                    </div>
                </div>

                <div class="space-y-2.5 text-xs">
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="font-bold text-slate-600 mb-0.5">Address</div>
                        <div class="text-slate-800 whitespace-pre-line" x-text="active?.address || '—'"></div>
                    </div>
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="font-bold text-slate-600 mb-0.5">Print Layout Changes</div>
                        <div class="text-slate-800 whitespace-pre-line" x-text="active?.print_layout_changes || '—'"></div>
                    </div>
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="font-bold text-slate-600 mb-0.5">Extra Fields Needed</div>
                        <div class="text-slate-800 whitespace-pre-line" x-text="active?.extra_fields_needed || '—'"></div>
                    </div>
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="font-bold text-slate-600 mb-0.5">Custom Reports Needed</div>
                        <div class="text-slate-800 whitespace-pre-line" x-text="active?.custom_reports_needed || '—'"></div>
                    </div>
                    <div class="p-3 rounded-lg bg-amber-50 border border-amber-200">
                        <div class="font-bold text-amber-900 mb-0.5">Additional Notes / Free Typing</div>
                        <div class="text-amber-950 whitespace-pre-line" x-text="active?.additional_notes || '—'"></div>
                    </div>
                    <div class="text-[11px] font-mono text-slate-400 break-all">
                        Submitted from: <span x-text="active?.submitted_from_url || '—'"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
