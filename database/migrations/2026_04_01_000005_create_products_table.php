<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('sku', 64)->unique();
            $table->string('barcode', 64)->nullable()->index();
            $table->string('hsn_code', 8)->index();
            $table->decimal('gst_rate', 5, 2)->default(18.00);
            $table->string('base_unit', 20);
            $table->string('secondary_unit', 20)->nullable();
            $table->decimal('conversion_factor', 10, 3)->default(1.000);
            $table->decimal('purchase_price', 12, 2)->default(0.00);
            $table->decimal('retail_price', 12, 2);
            $table->decimal('wholesale_price', 12, 2);
            $table->boolean('is_tax_inclusive')->default(true);
            $table->decimal('current_stock', 12, 3)->default(0.000);
            $table->decimal('low_stock_alert_qty', 12, 3)->default(10.000);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category_id', 'is_active']);
            $table->index(['current_stock', 'low_stock_alert_qty']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};