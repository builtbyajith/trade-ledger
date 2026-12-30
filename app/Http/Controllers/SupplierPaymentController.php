<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Services\SupplierLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SupplierPaymentController extends Controller
{
    public function store(Request $request, Supplier $supplier, SupplierLedgerService $ledger)
    {
        Gate::authorize('manage-purchases');

        $validated = $request->validate([
            'purchase_id'  => 'nullable|exists:purchases,id',
            'amount'       => 'required|numeric|gt:0',
            'payment_mode' => 'required|in:Cash,NEFT/RTGS,UPI,Cheque',
            'reference_no' => 'nullable|string|max:80',
            'payment_date' => 'required|date',
            'notes'        => 'nullable|string|max:500',
        ]);

        $validated['supplier_id'] = $supplier->id;
        $ledger->recordPayment($validated);

        return back()->with('success', 'Supplier payout recorded and allocated to pending bills.');
    }
}