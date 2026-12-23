<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'invoice_id', 'product_id', 'product_name', 'hsn_code',
        'unit_used', 'conversion_factor', 'quantity', 'base_qty_deducted',
        'unit_price', 'gst_rate', 'taxable_value',
        'cgst_amount', 'sgst_amount', 'igst_amount', 'line_total', 'cost_price_snapshot',
    ];

    protected $casts = [
        'conversion_factor' => 'decimal:3',
        'quantity' => 'decimal:3',
        'base_qty_deducted' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'taxable_value' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
        'cost_price_snapshot' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}