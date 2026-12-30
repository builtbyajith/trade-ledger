<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('credit_notes') && ! Schema::hasColumn('credit_notes', 'round_off')) {
            Schema::table('credit_notes', function (Blueprint $table) {
                $table->decimal('round_off', 8, 2)->default(0.00)->after('igst_total');
            });
        }

        if (Schema::hasTable('credit_note_items') && ! Schema::hasColumn('credit_note_items', 'invoice_item_id')) {
            Schema::table('credit_note_items', function (Blueprint $table) {
                $table->foreignId('invoice_item_id')->nullable()->after('credit_note_id')
                    ->constrained('invoice_items')->nullOnDelete();
            });
        }

        if (Schema::hasTable('purchase_return_items')) {
            Schema::table('purchase_return_items', function (Blueprint $table) {
                $table->decimal('base_qty_deducted', 12, 3)->change();
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->index('invoice_date', 'invoices_invoice_date_index');
            });
        }

        if (Schema::hasTable('purchases')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->index('supplier_id', 'purchases_supplier_id_index');
                $table->index('payment_status', 'purchases_payment_status_index');
            });
        }

        if (Schema::hasTable('purchase_returns')) {
            Schema::table('purchase_returns', function (Blueprint $table) {
                $table->index(['fy_year', 'return_date'], 'purchase_returns_fy_return_date_index');
            });
        }

        if (Schema::hasTable('supplier_payments')) {
            Schema::table('supplier_payments', function (Blueprint $table) {
                $table->index(['supplier_id', 'payment_date'], 'supplier_payments_supplier_date_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('supplier_payments')) {
            Schema::table('supplier_payments', function (Blueprint $table) {
                $table->dropIndex('supplier_payments_supplier_date_index');
            });
        }

        if (Schema::hasTable('purchase_returns')) {
            Schema::table('purchase_returns', function (Blueprint $table) {
                $table->dropIndex('purchase_returns_fy_return_date_index');
            });
        }

        if (Schema::hasTable('purchases')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->dropIndex('purchases_payment_status_index');
                $table->dropIndex('purchases_supplier_id_index');
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropIndex('invoices_invoice_date_index');
            });
        }

        if (Schema::hasTable('purchase_return_items')) {
            Schema::table('purchase_return_items', function (Blueprint $table) {
                $table->decimal('base_qty_deducted', 10, 3)->change();
            });
        }

        if (Schema::hasTable('credit_note_items') && Schema::hasColumn('credit_note_items', 'invoice_item_id')) {
            Schema::table('credit_note_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('invoice_item_id');
            });
        }

        if (Schema::hasTable('credit_notes') && Schema::hasColumn('credit_notes', 'round_off')) {
            Schema::table('credit_notes', function (Blueprint $table) {
                $table->dropColumn('round_off');
            });
        }
    }
};
