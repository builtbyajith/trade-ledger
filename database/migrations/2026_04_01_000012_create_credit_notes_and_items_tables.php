<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->string('fy_year', 7);
            $table->string('credit_note_no', 16)->unique();
            $table->date('return_date');
            $table->foreignId('original_invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('taxable_total', 12, 2);
            $table->decimal('cgst_total', 12, 2)->default(0.00);
            $table->decimal('sgst_total', 12, 2)->default(0.00);
            $table->decimal('igst_total', 12, 2)->default(0.00);
            $table->decimal('grand_total', 12, 2);
            $table->text('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['fy_year', 'return_date']);
        });

        Schema::create('credit_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_note_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity_returned', 10, 3);
            $table->string('unit_used', 20);
            $table->decimal('base_qty_restored', 12, 3);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('gst_rate', 5, 2);
            $table->decimal('taxable_value', 12, 2);
            $table->decimal('cgst_amount', 12, 2)->default(0.00);
            $table->decimal('sgst_amount', 12, 2)->default(0.00);
            $table->decimal('igst_amount', 12, 2)->default(0.00);
            $table->decimal('line_total', 12, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_note_items');
        Schema::dropIfExists('credit_notes');
    }
};