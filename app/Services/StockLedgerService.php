<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;

class StockLedgerService
{
    public function record(
        int $productId,
        string $type,
        float $quantityChange,
        string $referenceType,
        int $referenceId,
        ?string $notes = null
    ): StockMovement {
        $product = Product::where('id', $productId)->lockForUpdate()->firstOrFail();

        $newBalance = round((float) $product->current_stock + $quantityChange, 3);
        $product->update(['current_stock' => $newBalance]);

        return StockMovement::create([
            'product_id' => $product->id,
            'type' => $type,
            'quantity_change' => $quantityChange,
            'balance_after' => $newBalance,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'notes' => $notes,
            'user_id' => Auth::id(),
            'created_at' => now(),
        ]);
    }
}