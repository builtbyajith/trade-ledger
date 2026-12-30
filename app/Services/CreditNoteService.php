<?php

namespace App\Services;

use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreditNoteService
{
    public function __construct(
        private DocumentSequenceService $seq,
        private StockLedgerService $stock
    ) {}

    /**
     * Create a Credit Note inside a transaction with row-level locks
     * to prevent duplicate or over-returns under concurrent requests.
     */
    public function createForInvoice(Invoice $invoice, array $validated): CreditNote
    {
        $returnRows = collect($validated['items'])
            ->filter(fn (array $r) => (float) ($r['return_qty'] ?? 0) > 0)
            ->values();

        if ($returnRows->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Enter a return quantity greater than 0 for at least one item.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $validated, $returnRows) {
            $returnDate = now()->parse($validated['return_date']);
            $next = $this->seq->nextNumber('credit_note', $returnDate);

            // Lock all requested invoice_items rows for the duration of the transaction
            $itemIds = $returnRows->pluck('invoice_item_id')->map(fn ($id) => (int) $id)->all();
            $lockedItems = InvoiceItem::where('invoice_id', $invoice->id)
                ->whereIn('id', $itemIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $taxableTotal = 0.00;
            $cgstTotal    = 0.00;
            $sgstTotal    = 0.00;
            $igstTotal    = 0.00;
            $linePayloads = [];

            foreach ($returnRows as $idx => $row) {
                $invoiceItemId = (int) $row['invoice_item_id'];
                $origItem = $lockedItems->get($invoiceItemId);

                if (! $origItem) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.invoice_item_id" => 'Selected invoice item does not belong to this invoice.',
                    ]);
                }

                $requestedQty = round((float) $row['return_qty'], 3);

                $alreadyReturned = (float) CreditNoteItem::query()
                    ->join('credit_notes', 'credit_notes.id', '=', 'credit_note_items.credit_note_id')
                    ->where('credit_notes.original_invoice_id', $invoice->id)
                    ->where('credit_note_items.product_id', $origItem->product_id)
                    ->sum('credit_note_items.quantity_returned');

                $remainingQty = max(0.000, round((float) $origItem->quantity - $alreadyReturned, 3));

                if ($requestedQty > $remainingQty) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.return_qty" => "Cannot return {$requestedQty} {$origItem->unit_used} of {$origItem->product_name}. Only {$remainingQty} {$origItem->unit_used} remaining.",
                    ]);
                }

                $ratio = (float) $origItem->quantity > 0
                    ? ($requestedQty / (float) $origItem->quantity)
                    : 0.0;

                $taxable = round((float) $origItem->taxable_value * $ratio, 2);
                $cgst    = round((float) $origItem->cgst_amount * $ratio, 2);
                $sgst    = round((float) $origItem->sgst_amount * $ratio, 2);
                $igst    = round((float) $origItem->igst_amount * $ratio, 2);
                $lineTot = round($taxable + $cgst + $sgst + $igst, 2);

                $baseQtyRestored = round($requestedQty * (float) $origItem->conversion_factor, 3);

                $taxableTotal += $taxable;
                $cgstTotal    += $cgst;
                $sgstTotal    += $sgst;
                $igstTotal    += $igst;

                $linePayloads[] = [
                    'product_id'        => $origItem->product_id,
                    'product_name'      => $origItem->product_name,
                    'hsn_code'          => $origItem->hsn_code,
                    'unit_used'         => $origItem->unit_used,
                    'conversion_factor' => $origItem->conversion_factor,
                    'quantity_returned' => $requestedQty,
                    'base_qty_restored' => $baseQtyRestored,
                    'unit_price'        => $origItem->unit_price,
                    'gst_rate'          => $origItem->gst_rate,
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

            $cn = CreditNote::create([
                'fy_year'             => $next['fy_year'],
                'credit_note_no'      => $next['document_no'],
                'return_date'         => $returnDate->toDateString(),
                'original_invoice_id' => $invoice->id,
                'customer_id'         => $invoice->customer_id,
                'reason'              => $validated['reason'] ?? null,
                'taxable_total'       => round($taxableTotal, 2),
                'cgst_total'          => round($cgstTotal, 2),
                'sgst_total'          => round($sgstTotal, 2),
                'igst_total'          => round($igstTotal, 2),
                'round_off'           => $roundOff,
                'grand_total'         => $grandTotal,
                'user_id'             => Auth::id(),
            ]);

            foreach ($linePayloads as $item) {
                $cn->items()->create($item);

                $this->stock->record(
                    $item['product_id'],
                    'sale_return',
                    $item['base_qty_restored'],
                    CreditNote::class,
                    $cn->id,
                    "Credit Note: {$cn->credit_note_no} (Ref {$invoice->invoice_no})"
                );
            }

            return $cn;
        });
    }
}