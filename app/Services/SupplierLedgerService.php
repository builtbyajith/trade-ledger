<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SupplierLedgerService
{
    /**
     * Record a partial or lump-sum payout to a supplier and allocate it
     * against the specified purchase bill or oldest unpaid bills first.
     */
    public function recordPayment(array $data): SupplierPayment
    {
        return DB::transaction(function () use ($data) {
            $supplier = Supplier::where('id', $data['supplier_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $amount = round((float) $data['amount'], 2);

            $payment = SupplierPayment::create([
                'supplier_id'  => $supplier->id,
                'purchase_id'  => $data['purchase_id'] ?? null,
                'amount'       => $amount,
                'payment_mode' => $data['payment_mode'],
                'reference_no' => $data['reference_no'] ?? null,
                'payment_date' => $data['payment_date'],
                'notes'        => $data['notes'] ?? null,
                'created_by'   => Auth::id(),
            ]);

            $remaining = $amount;

            if (! empty($data['purchase_id'])) {
                $purchase = Purchase::where('id', $data['purchase_id'])
                    ->where('supplier_id', $supplier->id)
                    ->lockForUpdate()
                    ->first();

                if ($purchase) {
                    $this->applyAmountToPurchase($purchase, $remaining);
                }
            } else {
                // FIFO allocation: oldest unpaid/partial purchase bills first
                $pendingBills = Purchase::where('supplier_id', $supplier->id)
                    ->where('balance_due', '>', 0)
                    ->orderBy('invoice_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($pendingBills as $bill) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $applied = $this->applyAmountToPurchase($bill, $remaining);
                    $remaining = round($remaining - $applied, 2);
                }
            }

            return $payment;
        });
    }

    private function applyAmountToPurchase(Purchase $purchase, float $available): float
    {
        $due = round((float) $purchase->balance_due, 2);
        if ($due <= 0 || $available <= 0) {
            return 0.00;
        }

        $apply   = min($available, $due);
        $newPaid = round((float) $purchase->paid_amount + $apply, 2);
        $newDue  = max(0.00, round((float) $purchase->grand_total - $newPaid, 2));
        $status  = $newDue <= 0 ? 'paid' : ($newPaid > 0 ? 'partial' : 'unpaid');

        $purchase->update([
            'paid_amount'    => $newPaid,
            'balance_due'    => $newDue,
            'payment_status' => $status,
        ]);

        return $apply;
    }

    /**
     * Build chronological vendor statement with running payable balance.
     */
    public function getSupplierStatement(Supplier $supplier, ?string $from = null, ?string $to = null): array
    {
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate   = $to ? Carbon::parse($to)->endOfDay() : null;

        $entries = collect();

        // 1. Opening Balance
        if ((float) $supplier->opening_balance != 0.0) {
            $opening = round((float) $supplier->opening_balance, 2);
            $entries->push([
                'date'        => $supplier->created_at ?? now(),
                'sort_order'  => 0,
                'type'        => 'opening',
                'reference'   => 'OPENING',
                'description' => 'Opening Payable Balance',
                'credit'      => $opening > 0 ? $opening : 0.00,
                'debit'       => $opening < 0 ? abs($opening) : 0.00,
                'url'         => null,
            ]);
        }

        // 2. Purchases (Credit — increases payable)
        $purchases = Purchase::where('supplier_id', $supplier->id)->get();
        foreach ($purchases as $p) {
            $entries->push([
                'date'        => $p->invoice_date,
                'sort_order'  => 1,
                'type'        => 'purchase',
                'reference'   => $p->supplier_invoice_no,
                'description' => 'Purchase Bill · ' . ucfirst($p->payment_status),
                'credit'      => round((float) $p->grand_total, 2),
                'debit'       => 0.00,
                'url'         => route('purchases.show', $p),
            ]);
        }

        // 3. Vendor Damage Returns / Debit Notes (Debit — reduces payable)
        $purchaseIds = $purchases->pluck('id');
        if ($purchaseIds->isNotEmpty()) {
            $returns = PurchaseReturn::whereIn('purchase_id', $purchaseIds)->get();
            foreach ($returns as $ret) {
                $entries->push([
                    'date'        => $ret->return_date,
                    'sort_order'  => 2,
                    'type'        => 'debit_note',
                    'reference'   => $ret->debit_note_no,
                    'description' => 'Vendor Return / Debit Note' . ($ret->reason ? " ({$ret->reason})" : ''),
                    'credit'      => 0.00,
                    'debit'       => round((float) $ret->grand_total, 2),
                    'url'         => route('purchases.show', $ret->purchase_id),
                ]);
            }
        }

        // 4. Payments Made (Debit — reduces payable)
        $payments = SupplierPayment::where('supplier_id', $supplier->id)->get();
        foreach ($payments as $pay) {
            $entries->push([
                'date'        => $pay->payment_date,
                'sort_order'  => 3,
                'type'        => 'payment',
                'reference'   => $pay->reference_no ?: $pay->payment_mode,
                'description' => "Payment Made ({$pay->payment_mode})" . ($pay->notes ? " — {$pay->notes}" : ''),
                'credit'      => 0.00,
                'debit'       => round((float) $pay->amount, 2),
                'url'         => null,
            ]);
        }

        // Sort chronologically and compute running balance BEFORE date slicing
        // so opening balance reflects prior activity accurately.
        $sorted = $entries
            ->sortBy(fn ($e) => $e['date']->format('Y-m-d') . '-' . $e['sort_order'])
            ->values();

        $running = 0.00;
        $openingForPeriod = 0.00;
        $periodRows = collect();

        foreach ($sorted as $e) {
            $entryDate = $e['date'];
            $nextBalance = round($running + $e['credit'] - $e['debit'], 2);

            if ($fromDate && $entryDate->lt($fromDate)) {
                $running = $nextBalance;
                $openingForPeriod = $running;
                continue;
            }

            if ($toDate && $entryDate->gt($toDate)) {
                continue;
            }

            $running = $nextBalance;
            $e['running_balance'] = $running;
            $periodRows->push($e);
        }

        return [
            'supplier'        => $supplier,
            'from'            => $from,
            'to'              => $to,
            'opening_balance' => $openingForPeriod,
            'rows'            => $periodRows,
            'total_credit'    => round($periodRows->sum('credit'), 2),
            'total_debit'     => round($periodRows->sum('debit'), 2),
            'closing_balance' => $running,
        ];
    }
}