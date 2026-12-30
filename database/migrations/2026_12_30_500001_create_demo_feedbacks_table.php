<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->string('shop_name')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();

            $table->enum('gst_dealer_type', ['regular', 'composition'])->default('regular');
            $table->string('invoice_prefix', 20)->nullable()->default('PVC/26-27/');
            $table->enum('retail_tax_mode', ['inclusive', 'exclusive'])->default('inclusive');
            $table->boolean('allow_negative_stock')->default(false);
            $table->boolean('need_estimates')->default(true);
            $table->boolean('freight_gst_applicable')->default(true);
            $table->enum('eway_tn_limit', ['100000', '50000'])->default('100000');

            $table->enum('wholesale_printer', ['a4', 'a5', 'dot_matrix', 'thermal_80mm'])->default('a4');
            $table->enum('retail_printer', ['thermal_80mm', 'thermal_58mm', 'a4'])->default('thermal_80mm');
            $table->enum('label_printer', ['thermal_50x25', 'thermal_38x25_2up', 'a4_sticker_sheet', 'none'])->default('a4_sticker_sheet');
            $table->boolean('has_barcode_scanner')->default(false);

            $table->json('product_categories')->nullable();
            $table->text('print_layout_changes')->nullable();
            $table->text('extra_fields_needed')->nullable();
            $table->text('custom_reports_needed')->nullable();
            $table->text('additional_notes')->nullable();
            $table->enum('old_data_migration', ['fresh_start', 'excel_import'])->default('fresh_start');
            $table->string('submitted_from_url', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_feedbacks');
    }
};
