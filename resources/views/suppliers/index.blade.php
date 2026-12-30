@extends('layouts.app')

@section('title', 'Suppliers & Payable Ledger')

@section('content')
<div x-data="supplierDirectory(@js($settings->state_code ?? '33'))" class="p-6 space-y-5">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Suppliers &amp; Payable Ledger</h1>
            <p class="text-sm text-slate-500">Vendor directory, pending payables, track records, and payouts.</p>
        </div>
        <button type="button" @click="openCreate()"
                class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
            + Add Supplier
        </button>
    </div>

    @if(session('success'))
        <div class="px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-medium text-slate-500 uppercase">Total Suppliers</div>
            <div class="mt-1 text-2xl font-bold font-mono text-slate-900">{{ number_format($kpis['supplier_count']) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-medium text-slate-500 uppercase">Total Billed</div>
            <div class="mt-1 text-2xl font-bold font-mono text-slate-900">₹{{ number_format($kpis['total_billed'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-medium text-slate-500 uppercase">Total Paid</div>
            <div class="mt-1 text-2xl font-bold font-mono text-emerald-700">₹{{ number_format($kpis['total_paid'], 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-medium text-slate-500 uppercase">Pending Payable</div>
            <div class="mt-1 text-2xl font-bold font-mono {{ $kpis['total_payable'] > 0 ? 'text-rose-600' : 'text-slate-700' }}">
                ₹{{ number_format($kpis['total_payable'], 2) }}
            </div>
        </div>
    </div>

    <!-- Search -->
    <form method="GET" action="{{ route('suppliers.index') }}" class="flex flex-wrap gap-2 w-full max-w-md">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Search supplier name, GSTIN, or phone..."
               class="flex-1 border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium">Search</button>
    </form>

    <!-- Directory Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Supplier</th>
                    <th class="px-4 py-3">GSTIN / State</th>
                    <th class="px-4 py-3">Phone</th>
                    <th class="px-4 py-3 text-right">Total Billed</th>
                    <th class="px-4 py-3 text-right">Total Paid</th>
                    <th class="px-4 py-3 text-right">Pending Payable</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($suppliers as $s)
                    @php
                        $opening = (float) $s->opening_balance;
                        $billed  = (float) ($s->purchases_sum_grand_total ?? 0);
                        $paid    = (float) ($s->payments_sum_amount ?? 0);
                        $returns = (float) ($s->returns_total ?? 0);
                        $pending = round($opening + $billed - $paid - $returns, 2);
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-medium text-slate-900">
                            <a href="{{ route('suppliers.show', $s) }}" class="hover:text-indigo-600 hover:underline">
                                {{ $s->name }}
                            </a>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">
                            {{ $s->gstin ?: 'Unregistered' }} ({{ $s->state_code }})
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $s->phone ?: '—' }}</td>
                        <td class="px-4 py-3 text-right font-mono">₹{{ number_format($billed, 2) }}</td>
                        <td class="px-4 py-3 text-right font-mono text-emerald-700">₹{{ number_format($paid, 2) }}</td>
                        <td class="px-4 py-3 text-right font-mono font-semibold {{ $pending > 0 ? 'text-rose-600' : 'text-slate-500' }}">
                            ₹{{ number_format($pending, 2) }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                            <button type="button" @click="openPayout({{ $s->id }}, @js($s->name), {{ max(0, $pending) }})"
                                    class="px-2.5 py-1 rounded bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                                Quick Payout
                            </button>
                            <button type="button" @click="openEdit(@js($s))"
                                    class="px-2.5 py-1 rounded border border-slate-300 text-slate-700 text-xs font-medium hover:bg-slate-100">
                                Edit
                            </button>
                            <a href="{{ route('suppliers.show', $s) }}"
                               class="inline-block px-2.5 py-1 rounded border border-slate-300 text-slate-700 text-xs font-medium hover:bg-slate-100">
                                Ledger
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-400">No suppliers added yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-slate-100">{{ $suppliers->links() }}</div>
    </div>

    <!-- Add / Edit Supplier Modal -->
    <div x-show="formOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="formOpen = false" class="bg-white rounded-xl shadow-xl w-full max-w-lg p-5 space-y-4">
            <h3 class="text-lg font-bold text-slate-900" x-text="editingId ? 'Edit Supplier' : 'Add Supplier'"></h3>
            <form :action="editingId ? '/suppliers/' + editingId : '{{ route('suppliers.store') }}'" method="POST" class="space-y-3">
                @csrf
                <template x-if="editingId">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Supplier Name *</label>
                    <input type="text" name="name" x-model="form.name" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">GSTIN (15 chars)</label>
                        <input type="text" name="gstin" x-model="form.gstin" maxlength="15" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">State Code</label>
                        <input type="text" name="state_code" x-model="form.state_code" maxlength="2" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Phone</label>
                        <input type="text" name="phone" x-model="form.phone" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Opening Balance (₹)</label>
                        <input type="number" step="0.01" name="opening_balance" x-model="form.opening_balance" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Address</label>
                    <textarea name="address" x-model="form.address" rows="2" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Bank Details (Optional)</label>
                    <textarea name="bank_details" x-model="form.bank_details" rows="2" placeholder="Bank name, A/C No, IFSC, UPI..." class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="formOpen = false" class="px-4 py-2 text-sm rounded-lg border border-slate-300">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Quick Payout Modal -->
    <div x-show="payoutOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="payoutOpen = false" class="bg-white rounded-xl shadow-xl w-full max-w-md p-5 space-y-4">
            <h3 class="text-lg font-bold text-slate-900">Quick Payout — <span x-text="payout.name"></span></h3>
            <form :action="'/suppliers/' + payout.supplier_id + '/payments'" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Amount (₹) *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" x-model="payout.amount" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Payment Date *</label>
                        <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Mode *</label>
                        <select name="payment_mode" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                            <option value="Cash">Cash</option>
                            <option value="NEFT/RTGS">NEFT/RTGS</option>
                            <option value="UPI">UPI</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Reference No</label>
                        <input type="text" name="reference_no" placeholder="UTR / Chq No" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Notes</label>
                    <input type="text" name="notes" placeholder="Lump-sum payout (FIFO allocated)" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="payoutOpen = false" class="px-4 py-2 text-sm rounded-lg border border-slate-300">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700">Record Payout</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function supplierDirectory(defaultState) {
    return {
        formOpen: false,
        editingId: null,
        form: { name: '', gstin: '', state_code: defaultState, phone: '', address: '', bank_details: '', opening_balance: 0 },
        payoutOpen: false,
        payout: { supplier_id: null, name: '', amount: '' },
        openCreate() {
            this.editingId = null;
            this.form = { name: '', gstin: '', state_code: defaultState, phone: '', address: '', bank_details: '', opening_balance: 0 };
            this.formOpen = true;
        },
        openEdit(s) {
            this.editingId = s.id;
            this.form = {
                name: s.name || '',
                gstin: s.gstin || '',
                state_code: s.state_code || defaultState,
                phone: s.phone || '',
                address: s.address || '',
                bank_details: s.bank_details || '',
                opening_balance: s.opening_balance || 0,
            };
            this.formOpen = true;
        },
        openPayout(id, name, suggested) {
            this.payout = { supplier_id: id, name, amount: suggested > 0 ? suggested.toFixed(2) : '' };
            this.payoutOpen = true;
        },
    }
}
</script>
@endsection