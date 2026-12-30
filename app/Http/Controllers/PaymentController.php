<?php

namespace App\Http\Controllers;

use App\Services\LedgerService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function store(Request $request, LedgerService $ledger)
    {
        $validated = $request->validate([
            'customer_id' => 'required_without:invoice_id|nullable|exists:customers,id',
            'invoice_id' => 'required_without:customer_id|nullable|exists:invoices,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_mode' => 'required|in:Cash,UPI,NEFT/RTGS,Cheque',
            'reference_no' => 'nullable|string|max:100',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ]);

        $payment = $ledger->recordPayment($validated);

        return back()->with('success', "Payment of ₹{$payment->amount} ({$payment->payment_mode}) recorded.");
    }
}