<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNoteItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'credit_note_id', 'invoice_item_id', 'product_id', 'quantity_returned', 'unit_used',
        'base_qty_restored', 'unit_price', 'gst_rate', 'taxable_value',
        'cgst_amount', 'sgst_amount', 'igst_amount', 'line_total',
    ];

    protected $casts = [
        'quantity_returned' => 'decimal:3',
        'base_qty_restored' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'taxable_value' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function creditNote(): BelongsTo
    {
        return $this->belongsTo(CreditNote::class);
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}