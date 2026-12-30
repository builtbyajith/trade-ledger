<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemoFeedback extends Model
{
    protected $table = 'demo_feedbacks';

    protected $fillable = [
        'shop_name',
        'contact_person',
        'phone',
        'address',
        'gst_dealer_type',
        'invoice_prefix',
        'retail_tax_mode',
        'allow_negative_stock',
        'need_estimates',
        'freight_gst_applicable',
        'eway_tn_limit',
        'wholesale_printer',
        'retail_printer',
        'label_printer',
        'has_barcode_scanner',
        'product_categories',
        'print_layout_changes',
        'extra_fields_needed',
        'custom_reports_needed',
        'additional_notes',
        'old_data_migration',
        'submitted_from_url',
    ];

    protected $casts = [
        'allow_negative_stock' => 'boolean',
        'need_estimates' => 'boolean',
        'freight_gst_applicable' => 'boolean',
        'has_barcode_scanner' => 'boolean',
        'product_categories' => 'array',
    ];
}
