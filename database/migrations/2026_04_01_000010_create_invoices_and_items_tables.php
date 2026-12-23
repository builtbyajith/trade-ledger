<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('fy_year', 7);
            $table->enum('doc_type', ['tax_invoice', 'estimate'])->default('tax_invoice');
            $table->enum('billing_mode', ['retail', 'wholesale'])->default('retail');
            $table->string('invoice_no', 16)->unique();
            $table->date('invoice_date');
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name')->default('Walk-in Customer');
            $table->string('customer_gstin', 15)->nullable();
            $table->char('place_of_supply_code', 2)->default('33');
            $table->boolean('is_b2b')->default(false);

            $table->decimal('taxable_total', 12, 2)->default(0.00);
            $table->decimal('cgst_total', 12, 2)->default(0.00);
            $table->decimal('sgst_total', 12, 2)->default(0.00);
            $table->decimal('igst_total', 12, 2)->default(0.00);
            $table->decimal('freight_loading_charges', 12, 2)->default(0.00);
            $table->decimal('freight_gst_rate', 5, 2)->default(0.00);
            $table->decimal('freight_tax', 12, 2)->default(0.00);
            $table->decimal('round_off', 5, 2)->default(0.00);
            $table->decimal('grand_total', 12, 2)->default(0.00);

            $table->decimal('paid_amount', 12, 2)->default(0.00);
            $table->decimal('balance_due', 12, 2)->default(0.00);
            $table->enum('payment_status', ['paid', 'partial', 'unpaid'])->default('unpaid');

            $table->boolean('requires_eway_bill')->default(false);
            $table->string('eway_bill_no', 12)->nullable();
            $table->dateTime('eway_valid_until')->nullable();
            $table->string('vehicle_no', 20)->nullable();
            $table->string('transporter_name', 100)->nullable();
            $table->string('transporter_id', 15)->nullable();
            $table->unsignedInteger('distance_km')->nullable();

            $table->unsignedBigInteger('converted_from_estimate_id')->nullable();
            $table->boolean('is_converted')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['fy_year', 'doc_type', 'invoice_date']);
            $table->index(['customer_id', 'payment_status']);
            $table->index(['doc_type', 'requires_eway_bill', 'eway_bill_no']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('product_name');
            $table->string('hsn_code', 8);
            $table->string('unit_used', 20);
            $table->decimal('conversion_factor', 10, 3)->default(1.000);
            $table->decimal('quantity', 10, 3);
            $table->decimal('base_qty_deducted', 12, 3);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('gst_rate', 5, 2);
            $table->decimal('taxable_value', 12, 2);
            $table->decimal('cgst_amount', 12, 2)->default(0.00);
            $table->decimal('sgst_amount', 12, 2)->default(0.00);
            $table->decimal('igst_amount', 12, 2)->default(0.00);
            $table->decimal('line_total', 12, 2);
            $table->decimal('cost_price_snapshot', 12, 2)->default(0.00);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};