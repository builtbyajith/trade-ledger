@extends('layouts.app')

@section('title', 'Customers & Khata')

@section('content')
<div class="p-6 space-y-5">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Customers & Khata</h1>
            <p class="text-sm text-slate-500">Manage retail buyers, wholesale dealers, contractors, credit limits, and outstanding balances.</p>
        </div>
        <a href="{{ route('customers.create') }}"
           class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
            + Add Customer
        </a>
    </div>

    <!-- Search Bar -->
    <form action="{{ route('customers.index') }}" method="GET"
          class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[240px]">
            <label class="block text-[11px] font-medium text-slate-500 mb-1">Search Name / Phone / GSTIN</label>
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="e.g., Murugan Traders, 98422..., 33AAAAA..."
                   class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div class="flex items-center gap-2">
            <button type="submit"
                    class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                Search
            </button>
            @if(request('search'))
                <a href="{{ route('customers.index') }}"
                   class="px-3 py-2 rounded-lg border border-slate-300 text-slate-600 text-sm hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Customers Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Customer Name</th>
                        <th class="px-4 py-3">Phone</th>
                        <th class="px-4 py-3">GSTIN / State</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3 text-right">Credit Limit</th>
                        <th class="px-4 py-3 text-right">Total Due</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $customer)
                        @php
                            $totalDue = (float) ($customer->total_due ?? 0);
                            $creditLimit = (float) ($customer->credit_limit ?? 0);
                            $overLimit = $creditLimit > 0 && $totalDue > $creditLimit;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <a href="{{ route('customers.khata', $customer) }}"
                                   class="font-medium text-slate-900 hover:text-indigo-600 hover:underline">
                                    {{ $customer->name }}
                                </a>
                                @if($customer->address)
                                    <div class="text-[11px] text-slate-400 truncate max-w-xs" title="{{ $customer->address }}">
                                        {{ $customer->address }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-4 py-3 font-mono text-xs text-slate-600">
                                {{ $customer->phone ?: '—' }}
                            </td>

                            <td class="px-4 py-3">
                                @if($customer->gstin)
                                    <div class="font-mono text-xs text-slate-800">{{ $customer->gstin }}</div>
                                @else
                                    <div class="text-xs text-slate-400">Unregistered</div>
                                @endif
                                <div class="text-[11px] text-slate-500">
                                    {{ $customer->state_name }} ({{ $customer->state_code }})
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                @php
                                    $typeClass = match($customer->customer_type) {
                                        'wholesale' => 'bg-indigo-50 text-indigo-700',
                                        'contractor' => 'bg-amber-50 text-amber-700',
                                        default => 'bg-slate-100 text-slate-700',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium capitalize {{ $typeClass }}">
                                    {{ $customer->customer_type }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-600">
                                {{ $creditLimit > 0 ? '₹' . number_format($creditLimit, 2) : '—' }}
                            </td>

                            <td class="px-4 py-3 text-right font-mono text-xs">
                                <span class="{{ $totalDue > 0 ? 'text-rose-600 font-bold' : 'text-emerald-700 font-medium' }}">
                                    ₹{{ number_format($totalDue, 2) }}
                                </span>
                                @if($overLimit)
                                    <div class="text-[10px] font-sans text-rose-600 font-medium">Over limit</div>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('customers.khata', $customer) }}"
                                       class="px-2.5 py-1 text-xs rounded border border-indigo-200 bg-indigo-50 text-indigo-700 font-medium hover:bg-indigo-100">
                                        Khata
                                    </a>
                                    <a href="{{ route('customers.edit', $customer) }}"
                                       class="px-2.5 py-1 text-xs rounded border border-slate-200 text-slate-700 hover:bg-slate-100">
                                        Edit
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-400">
                                No customers found. Click <strong>+ Add Customer</strong> to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100">
            {{ $customers->links() }}
        </div>
    </div>
</div>
@endsection