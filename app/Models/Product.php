<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'sku', 'barcode', 'hsn_code', 'gst_rate',
        'base_unit', 'secondary_unit', 'conversion_factor',
        'purchase_price', 'retail_price', 'wholesale_price',
        'is_tax_inclusive', 'current_stock', 'low_stock_alert_qty', 'is_active',
    ];

    protected $casts = [
        'gst_rate' => 'decimal:2',
        'conversion_factor' => 'decimal:3',
        'purchase_price' => 'decimal:2',
        'retail_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'is_tax_inclusive' => 'boolean',
        'current_stock' => 'decimal:3',
        'low_stock_alert_qty' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}