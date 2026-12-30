<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Services\PurchaseReturnService;
use Illuminate\Http\Request;

class PurchaseReturnController extends Controller
{
    public function index(Request $request)
    {
        $query = PurchaseReturn::with(['purchase.supplier:id,name,gstin'])
            ->withSum('items as total_returned_qty', 'quantity_returned')
            ->latest('return_date')
            ->latest('id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('debit_note_no', 'like', "%{$search}%")
                    ->orWhere('supplier_name', 'like', "%{$search}%")
                    ->orWhere('supplier_gstin', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhereHas('purchase', fn ($pq) => $pq->where('supplier_invoice_no', 'like', "%{$search}%"));
            });
        }

        $debitNotes = $query->paginate(20)->withQueryString();

        $recentPurchases = Purchase::latest('invoice_date')
            ->latest('id')
            ->limit(50)
            ->get(['id', 'supplier_invoice_no', 'supplier_name', 'invoice_date', 'grand_total']);

        return view('purchases.returns-index', compact('debitNotes', 'recentPurchases'));
    }

    public function create(Purchase $purchase)
    {
        $purchase->load('items.product', 'returns');

        $returnedMap = PurchaseReturnItem::whereIn('purchase_item_id', $purchase->items->pluck('id'))
            ->selectRaw('purchase_item_id, COALESCE(SUM(quantity_returned), 0) as total_returned')
            ->groupBy('purchase_item_id')
            ->pluck('total_returned', 'purchase_item_id');

        foreach ($purchase->items as $item) {
            $hasDamageSplit = (float) ($item->damaged_qty ?? 0) > 0 || (float) ($item->accepted_qty ?? 0) > 0;
            $accepted = $hasDamageSplit ? (float) $item->accepted_qty : (float) $item->quantity;
            $already  = round((float) ($returnedMap[$item->id] ?? 0), 3);
            $item->already_returned_qty = $already;
            $item->returnable_qty = max(0.000, round($accepted - $already, 3));
        }

        $allFullyReturned = $purchase->items->isNotEmpty()
            && $purchase->items->every(fn ($i) => $i->returnable_qty <= 0);

        return view('purchases.return', compact('purchase', 'allFullyReturned'));
    }

    public function store(
        Request $request,
        Purchase $purchase,
        PurchaseReturnService $service
    ) {
        $validated = $request->validate([
            'return_date'              => 'required|date',
            'reason'                   => 'nullable|string|max:500',
            'items'                    => 'required|array|min:1',
            'items.*.purchase_item_id' => 'required|exists:purchase_items,id',
            'items.*.return_qty'       => 'nullable|numeric|min:0',
        ]);

        $debitNote = $service->createForPurchase($purchase, $validated);

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', "Debit Note {$debitNote->debit_note_no} created for ₹" . number_format($debitNote->grand_total, 2) . '.');
    }
}