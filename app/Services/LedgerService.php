<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\CreditNote;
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

        // 1. Invoices (Debit — increases balance due)
        $invoices = Invoice::where('customer_id', $customer->id)
            ->where('doc_type', 'tax_invoice')
            ->get();

        foreach ($invoices as $inv) {
            $entries->push([
                'date'        => $inv->invoice_date,
                'sort_order'  => 1,
                'id'          => $inv->id,
                'type'        => 'invoice',
                'reference'   => $inv->invoice_no,
                'description' => 'Tax Invoice (' . ucfirst($inv->billing_mode) . ')',
                'debit'       => round((float) $inv->grand_total, 2),
                'credit'      => 0.00,
            ]);
        }

        // 2. Payments (Credit — reduces balance due)
        $payments = Payment::where('customer_id', $customer->id)->get();

        foreach ($payments as $pay) {
            $entries->push([
                'date'        => $pay->payment_date,
                'sort_order'  => 2,
                'id'          => $pay->id,
                'type'        => 'payment',
                'reference'   => $pay->reference_no ?: $pay->payment_mode,
                'description' => 'Payment Received (' . $pay->payment_mode . ')',
                'debit'       => 0.00,
                'credit'      => round((float) $pay->amount, 2),
            ]);
        }

        // 3. Credit Notes / Sales Returns (Credit — reduces balance due)
        $creditNotes = CreditNote::with('originalInvoice:id,invoice_no')
            ->where('customer_id', $customer->id)
            ->get();

        foreach ($creditNotes as $cn) {
            $refInv = $cn->originalInvoice?->invoice_no;
            $entries->push([
                'date'        => $cn->return_date,
                'sort_order'  => 3,
                'id'          => $cn->id,
                'type'        => 'credit_note',
                'reference'   => $cn->credit_note_no,
                'description' => 'Credit Note / Return' . ($refInv ? " (Ref {$refInv})" : ''),
                'debit'       => 0.00,
                'credit'      => round((float) $cn->grand_total, 2),
            ]);
        }

        // Sort chronologically and calculate running balance
        $sorted = $entries
            ->sortBy(fn ($e) => $e['date']->format('Y-m-d') . '-' . $e['sort_order'] . '-' . str_pad((string) ($e['id'] ?? 0), 10, '0', STR_PAD_LEFT))
            ->values();

        $runningBalance = 0.00;
        $rows = $sorted->map(function ($e) use (&$runningBalance) {
            $runningBalance = round($runningBalance + $e['debit'] - $e['credit'], 2);
            $e['running_balance'] = $runningBalance;
            return $e;
        });

        return [
            'customer'        => $customer,
            'rows'            => $rows,
            'total_debit'     => round($rows->sum('debit'), 2),
            'total_credit'    => round($rows->sum('credit'), 2),
            'closing_balance' => $runningBalance,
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
                // FIFO allocation across oldest unpaid/partial tax invoices only
                $remaining = $amount;
                $openInvoices = Invoice::where('customer_id', $data['customer_id'])
                    ->where('doc_type', 'tax_invoice')
                    ->where('balance_due', '>', 0)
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
     * Apply a payment amount to a specific invoice (respecting prior Credit Notes on balance_due).
     */
    public function applyAmountToInvoice(Invoice $invoice, float $amount): void
    {
        $newPaid = round((float) $invoice->paid_amount + $amount, 2);
        $newBalance = max(0.00, round((float) $invoice->balance_due - $amount, 2));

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