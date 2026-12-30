<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\ShopSetting;
use App\Models\IndianState;
use App\Services\GstEngineService;
use App\Services\LedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::withSum(
            ['invoices as total_due' => fn ($q) => $q->where('doc_type', 'tax_invoice')],
            'balance_due'
        );

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('gstin', 'like', "%{$search}%");
            });
        }

        $customers = $query->orderBy('name')->paginate(25)->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        $states = IndianState::orderBy('code')->get();
        return view('customers.create', compact('states'));
    }

    public function store(Request $request, GstEngineService $gst)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'gstin' => 'nullable|string|size:15',
            'state_code' => 'required|string|size:2',
            'address' => 'nullable|string',
            'customer_type' => 'required|in:retail,wholesale,contractor',
            'credit_limit' => 'nullable|numeric|min:0',
        ]);

        $gstin = ! empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null;
        $stateCode = $gstin ? $gst->extractStateCode($gstin, $validated['state_code']) : $validated['state_code'];
        $stateName = IndianState::where('code', $stateCode)->value('name') ?? 'Tamil Nadu';

        Customer::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'gstin' => $gstin,
            'state_code' => $stateCode,
            'state_name' => $stateName,
            'address' => $validated['address'] ?? null,
            'customer_type' => $validated['customer_type'],
            'credit_limit' => $validated['credit_limit'] ?? 0.00,
        ]);

        return redirect()->route('customers.index')->with('success', 'Customer added successfully.');
    }

    public function show(Customer $customer)
    {
        return redirect()->route('customers.khata', $customer);
    }

    public function edit(Customer $customer)
    {
        $states = IndianState::orderBy('code')->get();
        return view('customers.edit', compact('customer', 'states'));
    }

    public function update(Request $request, Customer $customer, GstEngineService $gst)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'gstin' => 'nullable|string|size:15',
            'state_code' => 'required|string|size:2',
            'address' => 'nullable|string',
            'customer_type' => 'required|in:retail,wholesale,contractor',
            'credit_limit' => 'nullable|numeric|min:0',
        ]);

        $gstin = ! empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null;
        $stateCode = $gstin ? $gst->extractStateCode($gstin, $validated['state_code']) : $validated['state_code'];
        $stateName = IndianState::where('code', $stateCode)->value('name') ?? 'Tamil Nadu';

        $customer->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'gstin' => $gstin,
            'state_code' => $stateCode,
            'state_name' => $stateName,
            'address' => $validated['address'] ?? null,
            'customer_type' => $validated['customer_type'],
            'credit_limit' => $validated['credit_limit'] ?? 0.00,
        ]);

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully.');
    }

    public function khata(Customer $customer, LedgerService $ledger)
    {
        $statement = $ledger->getCustomerStatement($customer);

        return view('customers.khata', compact('statement'));
    }

    public function quickStore(Request $request, GstEngineService $gst): JsonResponse
    {
        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'nullable|string|max:20',
            'gstin'   => 'nullable|string|size:15',
            'address' => 'nullable|string|max:500',
        ]);

        $settings = ShopSetting::firstOrFail();
        $gstin = ! empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null;
        $stateCode = $gst->extractStateCode($gstin, $settings->state_code);
        $stateName = IndianState::where('code', $stateCode)->value('name') ?? $settings->state_name;
        $customerType = $gst->isValidGstin($gstin) ? 'wholesale' : 'retail';

        $customer = Customer::create([
            'name'          => trim($validated['name']),
            'phone'         => $validated['phone'] ?? null,
            'gstin'         => $gstin,
            'state_code'    => $stateCode,
            'state_name'    => $stateName,
            'address'       => $validated['address'] ?? null,
            'customer_type' => $customerType,
        ]);

        return response()->json([
            'status'   => 'ok',
            'customer' => [
                'id'            => (string) $customer->id,
                'name'          => $customer->name,
                'phone'         => $customer->phone,
                'gstin'         => $customer->gstin,
                'state_code'    => $customer->state_code,
                'customer_type' => $customer->customer_type,
            ],
        ], 201);
    }

    public function printKhata(Customer $customer, LedgerService $ledger)
    {
        $settings  = ShopSetting::firstOrFail();
        $statement = $ledger->getCustomerStatement($customer);

        return view('print.khata', compact('customer', 'settings', 'statement'));
    }
}