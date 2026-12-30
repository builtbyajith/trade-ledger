<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ShopSetting;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
        return DB::transaction(function () use ($productId, $type, $quantityChange, $referenceType, $referenceId, $notes) {
            $product = Product::where('id', $productId)->lockForUpdate()->firstOrFail();

            $quantityChange = round($quantityChange, 3);

            // Enforce negative-stock guard only on stock deductions (OUT)
            if ($quantityChange < 0) {
                $settings = ShopSetting::first();
                $allowNegative = (bool) ($settings?->allow_negative_stock ?? false);
                $baseQtyToDeduct = abs($quantityChange);

                if (
                    ! $allowNegative &&
                    bccomp(
                        number_format((float) $product->current_stock, 3, '.', ''),
                        number_format($baseQtyToDeduct, 3, '.', ''),
                        3
                    ) < 0
                ) {
                    throw ValidationException::withMessages([
                        'stock' => "Insufficient stock for {$product->name} (Available: {$product->current_stock} {$product->base_unit}).",
                    ]);
                }
            }

            $newBalance = round((float) $product->current_stock + $quantityChange, 3);
            $product->update(['current_stock' => $newBalance]);

            return StockMovement::create([
                'product_id'      => $product->id,
                'type'            => $type,
                'quantity_change' => $quantityChange,
                'balance_after'   => $newBalance,
                'reference_type'  => $referenceType,
                'reference_id'    => $referenceId,
                'notes'           => $notes,
                'user_id'         => Auth::id(),
                'created_at'      => now(),
            ]);
        });
    }
}