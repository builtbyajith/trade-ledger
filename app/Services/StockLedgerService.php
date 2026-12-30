<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ShopSetting;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class StockLedgerService
{
    public function record(
        int $productId,
        string $type,
        float $quantityChange,
        ?string $referenceType,
        ?int $referenceId,
        ?string $notes = null
    ): StockMovement {
        return DB::transaction(function () use ($productId, $type, $quantityChange, $referenceType, $referenceId, $notes) {
            $product = Product::where('id', $productId)->lockForUpdate()->firstOrFail();

            $quantityChange = round($quantityChange, 3);
            $currentStock = round((float) $product->current_stock, 3);
            $newBalance = round($currentStock + $quantityChange, 3);
            $finalNotes = $notes;

            // Enforce negative-stock guard only on stock deductions (OUT)
            if ($quantityChange < 0 && $newBalance < 0) {
                $settings = ShopSetting::first();
                $allowNegative = (bool) ($settings?->allow_negative_stock ?? false);

                if (! $allowNegative) {
                    throw ValidationException::withMessages([
                        'stock' => "Insufficient stock for {$product->name} (Available: {$product->current_stock} {$product->base_unit}).",
                    ]);
                }

                $flag = '[NEGATIVE STOCK ALLOWED]';
                $finalNotes = trim(($notes ? "{$notes} " : '') . $flag);

                Log::warning('Negative stock deduction allowed by setting', [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'type' => $type,
                    'previous_stock' => $currentStock,
                    'quantity_change' => $quantityChange,
                    'balance_after' => $newBalance,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'user_id' => Auth::id(),
                ]);
            }

            $product->update(['current_stock' => $newBalance]);

            return StockMovement::create([
                'product_id'      => $product->id,
                'type'            => $type,
                'quantity_change' => $quantityChange,
                'balance_after'   => $newBalance,
                'reference_type'  => $referenceType,
                'reference_id'    => $referenceId,
                'notes'           => $finalNotes,
                'user_id'         => Auth::id(),
                'created_at'      => now(),
            ]);
        });
    }
}