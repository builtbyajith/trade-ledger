<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LedgerService
{
    /**
     * Build a chronological customer khata statement with running balance.
     */
    public function getCustomerStatement(Customer $customer): array
    {
        $entries = collect();

        // Debits: Tax Invoices & unconverted Estimates
        $invoices = $customer->invoices()
            ->where(function ($q) {
                $q->where('doc_type', 'tax_invoice')
                  ->orWhere('is_converted', false);
            })
            ->get(['id', 'invoice_no', 'doc_type', 'invoice_date', 'grand_total']);

        foreach ($invoices as $inv) {
            $entries->push([
                'date' => $inv->invoice_date->format('Y-m-d'),
                'sort_key' => $inv->invoice_date->format('Ymd') . '_1_' . str_pad((string) $inv->id, 8, '0', STR_PAD_LEFT),
                'type' => $inv->doc_type === 'tax_invoice' ? 'Tax Invoice' : 'Estimate / Challan',
                'reference' => $inv->invoice_no,
                'debit' => (float) $inv->grand_total,
                'credit' => 0.00,
            ]);
        }

        // Credits: Payments
        $payments = $customer->payments()->get(['id', 'payment_date', 'payment_mode', 'reference_no', 'amount']);
        foreach ($payments as $pay) {
            $entries->push([
                'date' => $pay->payment_date->format('Y-m-d'),
                'sort_key' => $pay->payment_date->format('Ymd') . '_2_' . str_pad((string) $pay->id, 8, '0', STR_PAD_LEFT),
                'type' => 'Payment (' . $pay->payment_mode . ')',
                'reference' => $pay->reference_no ?: 'REC-' . $pay->id,
                'debit' => 0.00,
                'credit' => (float) $pay->amount,
            ]);
        }

        // Credits: Credit Notes (Sales Returns)
        $creditNotes = $customer->creditNotes()->get(['id', 'credit_note_no', 'return_date', 'grand_total']);
        foreach ($creditNotes as $cn) {
            $entries->push([
                'date' => $cn->return_date->format('Y-m-d'),
                'sort_key' => $cn->return_date->format('Ymd') . '_3_' . str_pad((string) $cn->id, 8, '0', STR_PAD_LEFT),
                'type' => 'Credit Note',
                'reference' => $cn->credit_note_no,
                'debit' => 0.00,
                'credit' => (float) $cn->grand_total,
            ]);
        }

        $sorted = $entries->sortBy('sort_key')->values();
        $runningBalance = 0.00;
        $totalDebit = 0.00;
        $totalCredit = 0.00;

        $rows = $sorted->map(function (array $row) use (&$runningBalance, &$totalDebit, &$totalCredit) {
            $runningBalance = round($runningBalance + $row['debit'] - $row['credit'], 2);
            $totalDebit += $row['debit'];
            $totalCredit += $row['credit'];
            $row['running_balance'] = $runningBalance;
            return $row;
        });

        return [
            'customer' => $customer,
            'rows' => $rows,
            'total_debit' => round($totalDebit, 2),
            'total_credit' => round($totalCredit, 2),
            'closing_balance' => round($runningBalance, 2),
        ];
    }

    /**
     * Record a partial, full, or lump-sum customer payment and update invoice balances.
     */
    public function recordPayment(array $data): Payment
    {
        return DB::transaction(function () use ($data) {
            $amount = round((float) $data['amount'], 2);
            $invoiceId = $data['invoice_id'] ?? null;

            $payment = Payment::create([
                'customer_id' => $data['customer_id'] ?? null,
                'invoice_id' => $invoiceId,
                'amount' => $amount,
                'payment_mode' => $data['payment_mode'],
                'reference_no' => $data['reference_no'] ?? null,
                'payment_date' => $data['payment_date'],
                'notes' => $data['notes'] ?? null,
                'user_id' => Auth::id(),
            ]);

            if ($invoiceId) {
                $invoice = Invoice::where('id', $invoiceId)->lockForUpdate()->firstOrFail();
                $this->applyAmountToInvoice($invoice, $amount);
            } elseif (! empty($data['customer_id'])) {
                // FIFO allocation across oldest unpaid/partial invoices
                $remaining = $amount;
                $openInvoices = Invoice::where('customer_id', $data['customer_id'])
                    ->where('balance_due', '>', 0)
                    ->where(function ($q) {
                        $q->where('doc_type', 'tax_invoice')
                          ->orWhere('is_converted', false);
                    })
                    ->orderBy('invoice_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($openInvoices as $invoice) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $apply = min($remaining, (float) $invoice->balance_due);
                    $this->applyAmountToInvoice($invoice, $apply);
                    $remaining = round($remaining - $apply, 2);
                }
            }

            return $payment;
        });
    }

    /**
     * Apply a credit (payment or credit note) to a specific invoice.
     */
    public function applyAmountToInvoice(Invoice $invoice, float $amount): void
    {
        $newPaid = round((float) $invoice->paid_amount + $amount, 2);
        $newBalance = max(0.00, round((float) $invoice->grand_total - $newPaid, 2));

        $status = match (true) {
            $newBalance <= 0.00 => 'paid',
            $newPaid > 0.00 => 'partial',
            default => 'unpaid',
        };

        $invoice->update([
            'paid_amount' => $newPaid,
            'balance_due' => $newBalance,
            'payment_status' => $status,
        ]);
    }
}