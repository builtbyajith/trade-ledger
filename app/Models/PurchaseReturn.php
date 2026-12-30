<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseReturn extends Model
{
    protected $fillable = [
        'fy_year', 'debit_note_no', 'purchase_id', 'return_date',
        'supplier_name', 'supplier_gstin', 'reason',
        'taxable_total', 'cgst_total', 'sgst_total', 'igst_total',
        'round_off', 'grand_total', 'user_id',
    ];

    protected $casts = [
        'return_date' => 'date',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }
}