<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('fy_year', 7);
            $table->string('supplier_name');
            $table->string('supplier_gstin', 15)->nullable()->index();
            $table->char('supplier_state_code', 2)->default('33');
            $table->string('supplier_invoice_no', 50);
            $table->date('invoice_date');
            $table->decimal('taxable_amount', 12, 2)->default(0.00);
            $table->decimal('cgst_amount', 12, 2)->default(0.00);
            $table->decimal('sgst_amount', 12, 2)->default(0.00);
            $table->decimal('igst_amount', 12, 2)->default(0.00);
            $table->decimal('round_off', 5, 2)->default(0.00);
            $table->decimal('grand_total', 12, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['supplier_gstin', 'supplier_invoice_no'], 'purchases_supplier_inv_unique');
            $table->index(['fy_year', 'invoice_date']);
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('unit_used', 20);
            $table->decimal('conversion_factor', 10, 3)->default(1.000);
            $table->decimal('quantity', 10, 3);
            $table->decimal('base_qty_added', 12, 3);
            $table->decimal('unit_cost', 12, 2);
            $table->decimal('gst_rate', 5, 2)->default(18.00);
            $table->decimal('taxable_amount', 12, 2);
            $table->decimal('cgst_amount', 12, 2)->default(0.00);
            $table->decimal('sgst_amount', 12, 2)->default(0.00);
            $table->decimal('igst_amount', 12, 2)->default(0.00);
            $table->decimal('line_total', 12, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
    }
};