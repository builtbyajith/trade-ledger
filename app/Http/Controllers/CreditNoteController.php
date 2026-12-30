<?php

namespace App\Http\Controllers;

use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use App\Models\Invoice;
use App\Models\ShopSetting;
use App\Services\CreditNoteService;
use App\Services\NumberToWordsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CreditNoteController extends Controller
{
    public function index()
    {
        Gate::authorize('manage-credit-notes');

        $creditNotes = CreditNote::with('originalInvoice:id,invoice_no', 'customer:id,name')
            ->latest('return_date')
            ->latest('id')
            ->paginate(20);

        return view('credit_notes.index', compact('creditNotes'));
    }

    public function create(Request $request, ?Invoice $invoice = null)
    {
        Gate::authorize('manage-credit-notes');

        $settings = ShopSetting::firstOrFail();

        $selectedInvoice = $invoice
            ? $invoice->load('items', 'customer')
            : ($request->filled('invoice_id')
                ? Invoice::with('items', 'customer')->find($request->integer('invoice_id'))
                : null);

        $allFullyReturned = false;

        if ($selectedInvoice) {
            $returnedByItem = CreditNoteItem::query()
                ->whereIn('invoice_item_id', $selectedInvoice->items->pluck('id'))
                ->selectRaw('invoice_item_id, COALESCE(SUM(quantity_returned), 0) as total_returned')
                ->groupBy('invoice_item_id')
                ->pluck('total_returned', 'invoice_item_id');

            $legacyReturnedByProduct = CreditNoteItem::query()
                ->join('credit_notes', 'credit_notes.id', '=', 'credit_note_items.credit_note_id')
                ->where('credit_notes.original_invoice_id', $selectedInvoice->id)
                ->whereNull('credit_note_items.invoice_item_id')
                ->selectRaw('credit_note_items.product_id, COALESCE(SUM(credit_note_items.quantity_returned), 0) as total_returned')
                ->groupBy('credit_note_items.product_id')
                ->pluck('total_returned', 'product_id');

            foreach ($selectedInvoice->items as $item) {
                $alreadyReturned = round(
                    (float) ($returnedByItem[$item->id] ?? 0) + (float) ($legacyReturnedByProduct[$item->product_id] ?? 0),
                    3
                );
                $returnableQty = max(0.000, round((float) $item->quantity - $alreadyReturned, 3));

                $item->already_returned_qty = $alreadyReturned;
                $item->returnable_qty = $returnableQty;
            }

            $allFullyReturned = $selectedInvoice->items->isNotEmpty()
                && $selectedInvoice->items->every(fn ($i) => $i->returnable_qty <= 0);
        }

        $taxInvoices = Invoice::where('doc_type', 'tax_invoice')
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'invoice_no', 'customer_name', 'invoice_date', 'grand_total']);

        return view('credit_notes.create', compact(
            'settings',
            'selectedInvoice',
            'taxInvoices',
            'allFullyReturned'
        ));
    }

    public function store(
        Request $request,
        Invoice $invoice,
        CreditNoteService $creditNoteService
    ) {
        Gate::authorize('manage-credit-notes');

        $validated = $request->validate([
            'return_date'             => 'required|date',
            'reason'                  => 'nullable|string|max:500',
            'items'                   => 'required|array|min:1',
            'items.*.invoice_item_id' => 'required|exists:invoice_items,id',
            'items.*.return_qty'      => 'nullable|numeric|min:0',
        ]);

        $creditNote = $creditNoteService->createForInvoice($invoice, $validated);

        return redirect()
            ->route('credit-notes.index')
            ->with('success', "Credit Note {$creditNote->credit_note_no} issued for ₹" . number_format($creditNote->grand_total, 2) . '.');
    }

    public function print(CreditNote $creditNote, NumberToWordsService $words)
    {
        Gate::authorize('manage-credit-notes');

        $creditNote->load([
            'items.product',
            'customer',
            'originalInvoice',
        ]);

        $settings = ShopSetting::firstOrFail();
        $amountInWords = $words->toIndianRupees((float) $creditNote->grand_total);

        return view('print.credit-note', compact('creditNote', 'settings', 'amountInWords'));
    }
}