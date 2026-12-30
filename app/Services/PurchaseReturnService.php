<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReturnService
{
    public function __construct(
        private DocumentSequenceService $seq,
        private StockLedgerService $stock
    ) {}

    public function createForPurchase(Purchase $purchase, array $validated): PurchaseReturn
    {
        $returnRows = collect($validated['items'])
            ->filter(fn (array $r) => (float) ($r['return_qty'] ?? 0) > 0)
            ->values();

        if ($returnRows->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Enter a return quantity greater than 0 for at least one item.',
            ]);
        }

        return DB::transaction(function () use ($purchase, $validated, $returnRows) {
            $lockedPurchase = Purchase::where('id', $purchase->id)->lockForUpdate()->firstOrFail();

            $returnDate = now()->parse($validated['return_date']);
            $next = $this->seq->nextNumber('debit_note', $returnDate);

            // Lock purchase items in id ASC order to prevent deadlocks
            $itemIds = $returnRows->pluck('purchase_item_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
            $lockedItems = PurchaseItem::with('product')
                ->where('purchase_id', $lockedPurchase->id)
                ->whereIn('id', $itemIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Pre-lock product rows in id ASC order to prevent deadlocks
            $productIds = $lockedItems->pluck('product_id')->unique()->sort()->values()->all();
            if (! empty($productIds)) {
                Product::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get();
            }

            // Aggregate quantities per purchase_item_id to prevent duplicate-row bypass
            $requestedByItem = [];
            foreach ($returnRows as $idx => $row) {
                $itemId = (int) $row['purchase_item_id'];
                if (! $lockedItems->has($itemId)) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.purchase_item_id" => 'Selected item does not belong to this purchase.',
                    ]);
                }
                $requestedByItem[$itemId] = round(
                    ($requestedByItem[$itemId] ?? 0.0) + (float) $row['return_qty'],
                    3
                );
            }

            $taxableTotal = 0.00;
            $cgstTotal    = 0.00;
            $sgstTotal    = 0.00;
            $igstTotal    = 0.00;
            $linePayloads = [];

            foreach ($requestedByItem as $itemId => $requestedQty) {
                $orig = $lockedItems->get($itemId);

                $hasDamageSplit = (float) ($orig->damaged_qty ?? 0) > 0 || (float) ($orig->accepted_qty ?? 0) > 0;
                $acceptedBasis = $hasDamageSplit ? (float) $orig->accepted_qty : (float) $orig->quantity;
                $alreadyReturned = (float) PurchaseReturnItem::where('purchase_item_id', $orig->id)
                    ->sum('quantity_returned');
                $remainingQty = max(0.000, round($acceptedBasis - $alreadyReturned, 3));

                if ($requestedQty > $remainingQty) {
                    throw ValidationException::withMessages([
                        'items' => "Cannot return {$requestedQty}. Only {$remainingQty} remaining for {$orig->product?->name}.",
                    ]);
                }

                $denom = (float) $orig->quantity > 0 ? (float) $orig->quantity : 1.0;
                $ratio = $requestedQty / $denom;

                $taxable = round((float) ($orig->taxable_amount ?? 0) * $ratio, 2);
                $cgst    = round((float) ($orig->cgst_amount ?? 0) * $ratio, 2);
                $sgst    = round((float) ($orig->sgst_amount ?? 0) * $ratio, 2);
                $igst    = round((float) ($orig->igst_amount ?? 0) * $ratio, 2);
                $lineTot = round($taxable + $cgst + $sgst + $igst, 2);

                $factor = (float) ($orig->conversion_factor ?? 1);
                $baseQtyDeducted = round($requestedQty * $factor, 3);

                $taxableTotal += $taxable;
                $cgstTotal    += $cgst;
                $sgstTotal    += $sgst;
                $igstTotal    += $igst;

                $linePayloads[] = [
                    'purchase_item_id'  => $orig->id,
                    'product_id'        => $orig->product_id,
                    'unit_used'         => $orig->unit_used ?? $orig->product?->base_unit ?? 'Unit',
                    'quantity_returned' => $requestedQty,
                    'base_qty_deducted' => $baseQtyDeducted,
                    'unit_price'        => $orig->unit_cost ?? 0,
                    'gst_rate'          => $orig->gst_rate ?? 0,
                    'taxable_value'     => $taxable,
                    'cgst_amount'       => $cgst,
                    'sgst_amount'       => $sgst,
                    'igst_amount'       => $igst,
                    'line_total'        => $lineTot,
                ];
            }

            $rawGrand   = round($taxableTotal + $cgstTotal + $sgstTotal + $igstTotal, 2);
            $grandTotal = round($rawGrand, 0);
            $roundOff   = round($grandTotal - $rawGrand, 2);

            $debitNote = PurchaseReturn::create([
                'fy_year'        => $next['fy_year'],
                'debit_note_no'  => $next['document_no'],
                'purchase_id'    => $lockedPurchase->id,
                'return_date'    => $returnDate->toDateString(),
                'supplier_name'  => $lockedPurchase->supplier_name ?? 'Supplier',
                'supplier_gstin' => $lockedPurchase->supplier_gstin ?? null,
                'reason'         => $validated['reason'] ?? null,
                'taxable_total'  => round($taxableTotal, 2),
                'cgst_total'     => round($cgstTotal, 2),
                'sgst_total'     => round($sgstTotal, 2),
                'igst_total'     => round($igstTotal, 2),
                'round_off'      => $roundOff,
                'grand_total'    => $grandTotal,
                'user_id'        => Auth::id(),
            ]);

            foreach ($linePayloads as $item) {
                $debitNote->items()->create($item);
            }

            // Deduct returned stock in product_id ASC order to prevent deadlocks
            $sortedLines = collect($linePayloads)->sortBy('product_id')->values();
            foreach ($sortedLines as $item) {
                $this->stock->record(
                    $item['product_id'],
                    'purchase_return',
                    -abs($item['base_qty_deducted']),
                    PurchaseReturn::class,
                    $debitNote->id,
                    "Debit Note: {$debitNote->debit_note_no} (Ref Purchase #{$lockedPurchase->id})"
                );
            }

            // Reduce purchase balance_due to stay consistent with SupplierLedgerService
            $currentDue = round((float) $lockedPurchase->balance_due, 2);
            if ($currentDue > 0) {
                $newDue = max(0.00, round($currentDue - $grandTotal, 2));
                $paid = round((float) $lockedPurchase->paid_amount, 2);
                $status = $newDue <= 0.00 ? 'paid' : ($paid > 0.00 ? 'partial' : 'unpaid');
                $lockedPurchase->update([
                    'balance_due' => $newDue,
                    'payment_status' => $status,
                ]);
            }

            return $debitNote;
        });
    }
}