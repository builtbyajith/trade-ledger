<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopSetting extends Model
{
    protected $fillable = [
        'shop_name', 'gstin', 'state_code', 'state_name', 'address', 'phone',
        'bank_name', 'account_no', 'ifsc_code', 'upi_id',
        'eway_inter_state_limit', 'eway_intra_state_limit', 'eway_intra_use_50k',
        'default_retail_format', 'default_wholesale_format', 'label_format', 'auto_print_on_save',
        'allow_negative_stock',
    ];

    protected $casts = [
        'eway_inter_state_limit' => 'decimal:2',
        'eway_intra_state_limit' => 'decimal:2',
        'eway_intra_use_50k' => 'boolean',
        'auto_print_on_save' => 'boolean',
        'allow_negative_stock' => 'boolean',
    ];
}