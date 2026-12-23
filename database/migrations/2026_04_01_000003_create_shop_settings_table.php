<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_settings', function (Blueprint $table) {
            $table->id();
            $table->string('shop_name');
            $table->string('gstin', 15)->nullable();
            $table->char('state_code', 2)->default('33');
            $table->string('state_name')->default('Tamil Nadu');
            $table->text('address');
            $table->string('phone', 20);
            $table->string('bank_name')->nullable();
            $table->string('account_no')->nullable();
            $table->string('ifsc_code', 20)->nullable();
            $table->string('upi_id')->nullable();

            // E-Way Bill Thresholds
            $table->decimal('eway_inter_state_limit', 12, 2)->default(50000.00);
            $table->decimal('eway_intra_state_limit', 12, 2)->default(100000.00);
            $table->boolean('eway_intra_use_50k')->default(false);

            // Adaptive Multi-Printer Profiles
            $table->enum('default_retail_format', ['thermal_80mm', 'thermal_58mm', 'a4', 'a5'])->default('thermal_80mm');
            $table->enum('default_wholesale_format', ['a4', 'a5', 'thermal_80mm'])->default('a4');
            $table->enum('label_format', ['thermal_50x25', 'thermal_38x25_2up', 'a4_sticker_sheet'])->default('thermal_50x25');
            $table->boolean('auto_print_on_save')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_settings');
    }
};