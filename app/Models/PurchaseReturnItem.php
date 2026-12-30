<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseReturnItem extends Model
{
    protected $fillable = [
        'purchase_return_id', 'purchase_item_id', 'product_id',
        'unit_used', 'quantity_returned', 'base_qty_deducted',
        'unit_price', 'gst_rate', 'taxable_value',
        'cgst_amount', 'sgst_amount', 'igst_amount', 'line_total',
    ];

    protected $casts = [
        'quantity_returned' => 'decimal:3',
        'base_qty_deducted' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'taxable_value' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function purchaseReturn(): BelongsTo
    {
        return $this->belongsTo(PurchaseReturn::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }
}