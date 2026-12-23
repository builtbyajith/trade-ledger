<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'fy_year', 'doc_type', 'billing_mode', 'invoice_no', 'invoice_date',
        'customer_id', 'customer_name', 'customer_gstin', 'place_of_supply_code', 'is_b2b',
        'taxable_total', 'cgst_total', 'sgst_total', 'igst_total',
        'freight_loading_charges', 'freight_gst_rate', 'freight_tax', 'round_off', 'grand_total',
        'paid_amount', 'balance_due', 'payment_status',
        'requires_eway_bill', 'eway_bill_no', 'eway_valid_until',
        'vehicle_no', 'transporter_name', 'transporter_id', 'distance_km',
        'converted_from_estimate_id', 'is_converted', 'user_id',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'is_b2b' => 'boolean',
        'taxable_total' => 'decimal:2',
        'cgst_total' => 'decimal:2',
        'sgst_total' => 'decimal:2',
        'igst_total' => 'decimal:2',
        'freight_loading_charges' => 'decimal:2',
        'freight_gst_rate' => 'decimal:2',
        'freight_tax' => 'decimal:2',
        'round_off' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'requires_eway_bill' => 'boolean',
        'eway_valid_until' => 'datetime',
        'distance_km' => 'integer',
        'is_converted' => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class, 'original_invoice_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}