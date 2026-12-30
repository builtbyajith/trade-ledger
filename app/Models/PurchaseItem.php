<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'purchase_id', 'product_id', 'unit_used', 'conversion_factor',
        'quantity', 'base_qty_added', 'unit_cost', 'gst_rate',
        'taxable_amount', 'cgst_amount', 'sgst_amount', 'igst_amount', 'line_total',
        'damaged_qty', 'accepted_qty'
    ];

    protected $casts = [
        'conversion_factor' => 'decimal:3',
        'quantity' => 'decimal:3',
        'damaged_qty' => 'decimal:3',
        'accepted_qty' => 'decimal:3',
        'base_qty_added' => 'decimal:3',
        'unit_cost' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'taxable_amount' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}