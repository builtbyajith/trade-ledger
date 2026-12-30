<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\ShopSetting;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\GstEngineService;
use App\Services\SupplierLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('manage-purchases');

        $query = Supplier::query()
            ->withSum('purchases', 'grand_total')
            ->withSum('payments', 'amount')
            ->orderBy('name');

        if ($request->filled('search')) {
            $s = trim($request->string('search'));
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")
                ->orWhere('gstin', 'like', "%{$s}%")
                ->orWhere('phone', 'like', "%{$s}%"));
        }

        $suppliers = $query->paginate(20)->withQueryString();
        $settings  = ShopSetting::firstOrFail();

        // Compute purchase returns total per supplier so row Pending Payable matches KPI & ledger
        $supplierIds = $suppliers->pluck('id')->all();
        $returnsBySupplier = empty($supplierIds)
            ? collect()
            : PurchaseReturn::query()
                ->join('purchases', 'purchases.id', '=', 'purchase_returns.purchase_id')
                ->whereIn('purchases.supplier_id', $supplierIds)
                ->selectRaw('purchases.supplier_id, COALESCE(SUM(purchase_returns.grand_total), 0) as returns_total')
                ->groupBy('purchases.supplier_id')
                ->pluck('returns_total', 'supplier_id');

        foreach ($suppliers as $s) {
            $s->returns_total = round((float) ($returnsBySupplier[$s->id] ?? 0), 2);
        }

        // KPI totals across all suppliers
        $totalBilled  = (float) Purchase::whereNotNull('supplier_id')->sum('grand_total');
        $totalPaid    = (float) SupplierPayment::sum('amount');
        $totalOpening = (float) Supplier::sum('opening_balance');
        $totalReturns = (float) PurchaseReturn::whereHas('purchase', fn ($q) => $q->whereNotNull('supplier_id'))->sum('grand_total');
        $totalPayable = round($totalOpening + $totalBilled - $totalPaid - $totalReturns, 2);

        $kpis = [
            'supplier_count' => Supplier::count(),
            'total_billed'   => $totalBilled,
            'total_paid'     => $totalPaid,
            'total_payable'  => $totalPayable,
        ];

        return view('suppliers.index', compact('suppliers', 'settings', 'kpis'));
    }

    public function store(Request $request, GstEngineService $gst)
    {
        Gate::authorize('manage-purchases');
        $settings = ShopSetting::firstOrFail();

        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'gstin'           => 'nullable|string|size:15',
            'state_code'      => 'nullable|string|size:2',
            'phone'           => 'nullable|string|max:20',
            'email'           => 'nullable|email|max:255',
            'address'         => 'nullable|string|max:500',
            'bank_details'    => 'nullable|string|max:500',
            'opening_balance' => 'nullable|numeric',
        ]);

        $gstin = ! empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null;
        $stateCode = $validated['state_code'] ?: $gst->extractStateCode($gstin, $settings->state_code);

        $supplier = Supplier::create([
            'name'            => $validated['name'],
            'gstin'           => $gstin,
            'state_code'      => $stateCode,
            'phone'           => $validated['phone'] ?? null,
            'email'           => $validated['email'] ?? null,
            'address'         => $validated['address'] ?? null,
            'bank_details'    => $validated['bank_details'] ?? null,
            'opening_balance' => round((float) ($validated['opening_balance'] ?? 0), 2),
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', "Supplier {$supplier->name} added.");
    }

    public function quickStore(Request $request, GstEngineService $gst)
    {
        Gate::authorize('manage-purchases');
        $settings = ShopSetting::firstOrFail();

        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'gstin'      => 'nullable|string|size:15',
            'state_code' => 'nullable|string|size:2',
            'phone'      => 'nullable|string|max:20',
            'address'    => 'nullable|string|max:500',
        ]);

        $gstin = ! empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null;
        $stateCode = $validated['state_code'] ?: $gst->extractStateCode($gstin, $settings->state_code);

        $supplier = Supplier::create([
            'name'            => $validated['name'],
            'gstin'           => $gstin,
            'state_code'      => $stateCode,
            'phone'           => $validated['phone'] ?? null,
            'address'         => $validated['address'] ?? null,
            'opening_balance' => 0,
        ]);

        return response()->json([
            'supplier' => $supplier,
            'message'  => 'Supplier created.',
        ], 201);
    }

    public function update(Request $request, Supplier $supplier, GstEngineService $gst)
    {
        Gate::authorize('manage-purchases');
        $settings = ShopSetting::firstOrFail();

        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'gstin'           => 'nullable|string|size:15',
            'state_code'      => 'nullable|string|size:2',
            'phone'           => 'nullable|string|max:20',
            'email'           => 'nullable|email|max:255',
            'address'         => 'nullable|string|max:500',
            'bank_details'    => 'nullable|string|max:500',
            'opening_balance' => 'nullable|numeric',
        ]);

        $gstin = ! empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null;
        $stateCode = $validated['state_code'] ?: $gst->extractStateCode($gstin, $settings->state_code);

        $supplier->update([
            'name'            => $validated['name'],
            'gstin'           => $gstin,
            'state_code'      => $stateCode,
            'phone'           => $validated['phone'] ?? null,
            'email'           => $validated['email'] ?? null,
            'address'         => $validated['address'] ?? null,
            'bank_details'    => $validated['bank_details'] ?? null,
            'opening_balance' => round((float) ($validated['opening_balance'] ?? 0), 2),
        ]);

        return back()->with('success', "Supplier {$supplier->name} updated.");
    }

    public function show(Request $request, Supplier $supplier, SupplierLedgerService $ledger)
    {
        Gate::authorize('manage-purchases');

        $from = $request->input('from');
        $to   = $request->input('to');

        $statement = $ledger->getSupplierStatement($supplier, $from, $to);

        $purchases = Purchase::withCount('items')
            ->where('supplier_id', $supplier->id)
            ->latest('invoice_date')
            ->latest('id')
            ->get();

        $payments = SupplierPayment::with('purchase:id,supplier_invoice_no')
            ->where('supplier_id', $supplier->id)
            ->latest('payment_date')
            ->latest('id')
            ->get();

        $returns = PurchaseReturn::with('purchase:id,supplier_invoice_no')
            ->whereIn('purchase_id', $purchases->pluck('id'))
            ->latest('return_date')
            ->latest('id')
            ->get();

        $unpaidPurchases = $purchases->where('balance_due', '>', 0)->values();

        return view('suppliers.show', compact(
            'supplier',
            'statement',
            'purchases',
            'payments',
            'returns',
            'unpaidPurchases'
        ));
    }

    public function printStatement(Request $request, Supplier $supplier, SupplierLedgerService $ledger)
    {
        Gate::authorize('manage-purchases');

        $settings  = ShopSetting::firstOrFail();
        $statement = $ledger->getSupplierStatement(
            $supplier,
            $request->input('from'),
            $request->input('to')
        );

        return view('print.supplier-statement', compact('supplier', 'settings', 'statement'));
    }
}