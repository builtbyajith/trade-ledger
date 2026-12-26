@extends('layouts.app')

@section('title', 'Edit Customer — ' . $customer->name)

@section('content')
<div x-data="customerForm({
        gstin: '{{ old('gstin', $customer->gstin ?? '') }}',
        stateCode: '{{ old('state_code', $customer->state_code ?? '33') }}',
     })" class="p-6 space-y-6 max-w-3xl">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('customers.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; Back to Customers</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Edit Customer</h1>
            <p class="text-sm text-slate-500">{{ $customer->name }}</p>
        </div>
        <a href="{{ route('customers.khata', $customer) }}"
           class="px-4 py-2 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 text-sm font-medium hover:bg-indigo-100">
            View Khata Statement
        </a>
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

    <form action="{{ route('customers.update', $customer) }}" method="POST" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Customer / Firm Name *</label>
                <input type="text" name="name" value="{{ old('name', $customer->name) }}" required
                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Phone Number</label>
                <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" maxlength="20"
                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Customer Type *</label>
                <select name="customer_type" required
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                    <option value="retail" {{ old('customer_type', $customer->customer_type) === 'retail' ? 'selected' : '' }}>Retail</option>
                    <option value="wholesale" {{ old('customer_type', $customer->customer_type) === 'wholesale' ? 'selected' : '' }}>Wholesale</option>
                    <option value="contractor" {{ old('customer_type', $customer->customer_type) === 'contractor' ? 'selected' : '' }}>Contractor / Plumber</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">
                    GSTIN (15 characters, Optional)
                    <span x-show="gstinValid" class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">Valid</span>
                </label>
                <input type="text" name="gstin" x-model="gstin" @input="syncStateFromGstin()" maxlength="15"
                       placeholder="33AAAAA0000A1Z5"
                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm uppercase font-mono">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">State (Place of Supply) *</label>
                <select name="state_code" x-model="stateCode" required
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
                    @foreach($states as $state)
                        <option value="{{ $state->code }}">
                            {{ $state->code }} — {{ $state->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Credit Limit (₹)</label>
                <input type="number" step="0.01" min="0" name="credit_limit" value="{{ old('credit_limit', $customer->credit_limit) }}"
                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Billing / Delivery Address</label>
                <textarea name="address" rows="3"
                          class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">{{ old('address', $customer->address) }}</textarea>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <a href="{{ route('customers.index') }}"
               class="px-5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-medium hover:bg-slate-50">
                Cancel
            </a>
            <button type="submit"
                    class="px-6 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                Update Customer
            </button>
        </div>
    </form>
</div>

<script>
function customerForm(initial) {
    return {
        gstin: initial.gstin || '',
        stateCode: initial.stateCode || '33',
        get gstinValid() {
            return /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/.test(this.gstin.trim().toUpperCase());
        },
        syncStateFromGstin() {
            const g = this.gstin.trim().toUpperCase();
            if (g.length >= 2 && /^[0-9]{2}/.test(g)) {
                this.stateCode = g.substring(0, 2);
            }
        }
    }
}
</script>
@endsection