<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $query = StockMovement::with('product:id,name,sku,base_unit')
            ->latest('created_at')
            ->latest('id');

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->integer('product_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                  ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")
                      ->orWhere('sku', 'like', "%{$search}%"));
            });
        }

        $movements = $query->paginate(30)->withQueryString();
        $products = Product::orderBy('name')->get(['id', 'name', 'sku', 'base_unit', 'current_stock']);

        return view('stock_ledger.index', compact('movements', 'products'));
    }

    public function storeAdjustment(Request $request)
    {
        Gate::authorize('is-owner');

        $validated = $request->validate([
            'product_id'      => 'required|exists:products,id',
            'adjustment_type' => 'required|in:damage,internal_use,audit_add,audit_deduct',
            'quantity'        => 'required|numeric|gt:0',
            'notes'           => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($validated) {
            $product = Product::where('id', $validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $qty = round((float) $validated['quantity'], 3);
            $isOut = in_array($validated['adjustment_type'], ['damage', 'internal_use', 'audit_deduct'], true);
            $delta = $isOut ? -$qty : $qty;

            $newBalance = round((float) $product->current_stock + $delta, 3);
            if ($newBalance < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Insufficient stock. Current stock is {$product->current_stock} {$product->base_unit}.",
                ]);
            }

            $product->update(['current_stock' => $newBalance]);

            $label = match ($validated['adjustment_type']) {
                'damage'       => 'Warehouse Damage / Breakage',
                'internal_use' => 'Internal Use',
                'audit_add'    => 'Physical Audit Correction (+)',
                'audit_deduct' => 'Physical Audit Correction (-)',
            };

            StockMovement::create([
                'product_id'      => $product->id,
                'type'            => 'adjustment',
                'quantity_change' => $delta,
                'balance_after'   => $newBalance,
                'reference_type'  => null,
                'reference_id'    => null,
                'notes'           => "[{$label}] " . trim($validated['notes']),
                'user_id'         => Auth::id(),
                'created_at'      => now(),
            ]);
        });

        return back()->with('success', 'Stock adjustment recorded and audit ledger updated.');
    }
}