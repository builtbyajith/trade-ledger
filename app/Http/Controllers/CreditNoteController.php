<?php

namespace App\Http\Controllers;

use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ShopSetting;
use App\Services\DocumentSequenceService;
use App\Services\LedgerService;
use App\Services\StockLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreditNoteController extends Controller
{
    public function index()
    {
        $creditNotes = CreditNote::with('originalInvoice:id,invoice_no', 'customer:id,name')
            ->latest('return_date')
            ->latest('id')
            ->paginate(20);

        return view('credit_notes.index', compact('creditNotes'));
    }

    public function store(
        Request $request,
        Invoice $invoice,
        DocumentSequenceService $seq,
        StockLedgerService $stock,
        LedgerService $ledger
    ) {
        Gate::authorize('manage-credit-notes');
        abort_if($invoice->doc_type !== 'tax_invoice', 422, 'Credit notes can only be issued against Tax Invoices.');

        $validated = $request->validate([
            'return_date' => 'required|date',
            'reason' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.unit_used' => 'required|string|max:20',
            'items.*.quantity_returned' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.gst_rate' => 'required|numeric|in:0,5,12,18,28',
        ]);

        $settings = ShopSetting::firstOrFail();
        $isIntraState = ($invoice->place_of_supply_code === $settings->state_code);

        $creditNote = DB::transaction(function () use ($validated, $invoice, $isIntraState, $seq, $stock, $ledger) {
            $next = $seq->nextNumber('credit_note', now());

            $taxableTotal = 0.0;
            $cgstTotal = 0.0;
            $sgstTotal = 0.0;
            $igstTotal = 0.0;
            $prepared = [];

            foreach ($validated['items'] as $row) {
                $product = Product::findOrFail($row['product_id']);
                $factor = ($product->secondary_unit && $row['unit_used'] === $product->secondary_unit)
                    ? (float) $product->conversion_factor
                    : 1.000;

                $qty = (float) $row['quantity_returned'];
                $baseRestored = round($qty * $factor, 3);
                $gross = round($qty * (float) $row['unit_price'], 2);
                $gstRate = (float) $row['gst_rate'];

                $taxable = $gstRate > 0 ? round($gross / (1 + ($gstRate / 100)), 2) : $gross;
                $tax = round($gross - $taxable, 2);

                if ($isIntraState) {
                    $cgst = round($tax / 2, 2);
                    $sgst = round($tax - $cgst, 2);
                    $igst = 0.00;
                } else {
                    $cgst = 0.00;
                    $sgst = 0.00;
                    $igst = $tax;
                }

                $taxableTotal += $taxable;
                $cgstTotal += $cgst;
                $sgstTotal += $sgst;
                $igstTotal += $igst;

                $prepared[] = [
                    'product_id' => $product->id,
                    'quantity_returned' => $qty,
                    'unit_used' => $row['unit_used'],
                    'base_qty_restored' => $baseRestored,
                    'unit_price' => (float) $row['unit_price'],
                    'gst_rate' => $gstRate,
                    'taxable_value' => $taxable,
                    'cgst_amount' => $cgst,
                    'sgst_amount' => $sgst,
                    'igst_amount' => $igst,
                    'line_total' => round($taxable + $cgst + $sgst + $igst, 2),
                ];
            }

            $grandTotal = round($taxableTotal + $cgstTotal + $sgstTotal + $igstTotal, 2);

            $creditNote = CreditNote::create([
                'fy_year' => $next['fy_year'],
                'credit_note_no' => $next['document_no'],
                'return_date' => $validated['return_date'],
                'original_invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'taxable_total' => round($taxableTotal, 2),
                'cgst_total' => round($cgstTotal, 2),
                'sgst_total' => round($sgstTotal, 2),
                'igst_total' => round($igstTotal, 2),
                'grand_total' => $grandTotal,
                'reason' => $validated['reason'] ?? null,
                'user_id' => Auth::id(),
            ]);

            foreach ($prepared as $item) {
                $creditNote->items()->create($item);

                // Restore returned stock to ledger
                $stock->record(
                    $item['product_id'],
                    'sale_return',
                    $item['base_qty_restored'],
                    CreditNote::class,
                    $creditNote->id,
                    "Return against {$invoice->invoice_no}"
                );
            }

            // Credit return value against pending invoice balance
            $ledger->applyAmountToInvoice($invoice, $grandTotal);

            return $creditNote;
        });

        return back()->with('success', "Credit Note {$creditNote->credit_note_no} issued and stock restored.");
    }
}