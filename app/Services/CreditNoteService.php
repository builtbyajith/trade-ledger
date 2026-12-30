<?php

namespace App\Services;

use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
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
            $lockedInvoice = Invoice::where('id', $invoice->id)->lockForUpdate()->firstOrFail();

            if ($lockedInvoice->doc_type !== 'tax_invoice') {
                throw ValidationException::withMessages([
                    'invoice' => 'Credit Notes can only be issued against GST Tax Invoices.',
                ]);
            }

            $returnDate = now()->parse($validated['return_date']);
            $next = $this->seq->nextNumber('credit_note', $returnDate);

            // Lock all requested invoice_items rows ordered by id ASC to prevent deadlocks
            $itemIds = $returnRows->pluck('invoice_item_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
            $lockedItems = InvoiceItem::where('invoice_id', $lockedInvoice->id)
                ->whereIn('id', $itemIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Pre-lock involved product rows ordered by id ASC to prevent deadlocks
            $productIds = $lockedItems->pluck('product_id')->unique()->sort()->values()->all();
            if (! empty($productIds)) {
                Product::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get();
            }

            // Aggregate return quantities per invoice_item_id to prevent duplicate-row bypass
            $requestedByItem = [];
            foreach ($returnRows as $idx => $row) {
                $invoiceItemId = (int) $row['invoice_item_id'];
                if (! $lockedItems->has($invoiceItemId)) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.invoice_item_id" => 'Selected invoice item does not belong to this invoice.',
                    ]);
                }
                $requestedByItem[$invoiceItemId] = round(
                    ($requestedByItem[$invoiceItemId] ?? 0.0) + (float) $row['return_qty'],
                    3
                );
            }

            $taxableTotal = 0.00;
            $cgstTotal    = 0.00;
            $sgstTotal    = 0.00;
            $igstTotal    = 0.00;
            $linePayloads = [];

            foreach ($requestedByItem as $invoiceItemId => $requestedQty) {
                $origItem = $lockedItems->get($invoiceItemId);

                // Prefer exact invoice_item_id matching; fall back to legacy rows without invoice_item_id
                $alreadyReturnedByItem = (float) CreditNoteItem::query()
                    ->where('invoice_item_id', $origItem->id)
                    ->sum('quantity_returned');

                $legacyAlreadyReturned = (float) CreditNoteItem::query()
                    ->join('credit_notes', 'credit_notes.id', '=', 'credit_note_items.credit_note_id')
                    ->where('credit_notes.original_invoice_id', $lockedInvoice->id)
                    ->whereNull('credit_note_items.invoice_item_id')
                    ->where('credit_note_items.product_id', $origItem->product_id)
                    ->sum('credit_note_items.quantity_returned');

                $alreadyReturned = round($alreadyReturnedByItem + $legacyAlreadyReturned, 3);
                $remainingQty = max(0.000, round((float) $origItem->quantity - $alreadyReturned, 3));

                if ($requestedQty > $remainingQty) {
                    throw ValidationException::withMessages([
                        'items' => "Cannot return {$requestedQty} {$origItem->unit_used} of {$origItem->product_name}. Only {$remainingQty} {$origItem->unit_used} remaining.",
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
                    'invoice_item_id'   => $origItem->id,
                    'product_id'        => $origItem->product_id,
                    'unit_used'         => $origItem->unit_used,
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
                'original_invoice_id' => $lockedInvoice->id,
                'customer_id'         => $lockedInvoice->customer_id,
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
            }

            // Restore stock in sorted product_id ASC order to prevent deadlocks
            $sortedLines = collect($linePayloads)->sortBy('product_id')->values();
            foreach ($sortedLines as $item) {
                $this->stock->record(
                    $item['product_id'],
                    'sale_return',
                    $item['base_qty_restored'],
                    CreditNote::class,
                    $cn->id,
                    "Credit Note: {$cn->credit_note_no} (Ref {$lockedInvoice->invoice_no})"
                );
            }

            // Adjust original invoice balance_due if it still has pending balance
            $currentDue = round((float) $lockedInvoice->balance_due, 2);
            if ($currentDue > 0) {
                $newDue = max(0.00, round($currentDue - $grandTotal, 2));
                $paid = round((float) $lockedInvoice->paid_amount, 2);
                $status = $newDue <= 0.00 ? 'paid' : ($paid > 0.00 ? 'partial' : 'unpaid');
                $lockedInvoice->update([
                    'balance_due' => $newDue,
                    'payment_status' => $status,
                ]);
            }

            return $cn;
        });
    }
}