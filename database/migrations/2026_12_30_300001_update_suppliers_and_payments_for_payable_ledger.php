<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('gstin', 15)->nullable()->index();
                $table->string('state_code', 2)->default('33');
                $table->string('phone', 20)->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->text('bank_details')->nullable();
                $table->decimal('opening_balance', 12, 2)->default(0);
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('suppliers', 'bank_details')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->text('bank_details')->nullable()->after('address');
            });
        }

        if (Schema::hasTable('purchases')) {
            Schema::table('purchases', function (Blueprint $table) {
                if (! Schema::hasColumn('purchases', 'supplier_id')) {
                    $table->foreignId('supplier_id')->nullable()->after('fy_year')
                        ->constrained('suppliers')->nullOnDelete();
                }
                if (! Schema::hasColumn('purchases', 'paid_amount')) {
                    $table->decimal('paid_amount', 12, 2)->default(0)->after('grand_total');
                }
                if (! Schema::hasColumn('purchases', 'balance_due')) {
                    $table->decimal('balance_due', 12, 2)->default(0)->after('paid_amount');
                }
                if (! Schema::hasColumn('purchases', 'payment_status')) {
                    $table->enum('payment_status', ['paid', 'partial', 'unpaid'])->default('unpaid')->after('balance_due');
                }
            });
        }

        if (! Schema::hasTable('supplier_payments')) {
            Schema::create('supplier_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $table->foreignId('purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
                $table->decimal('amount', 12, 2);
                $table->enum('payment_mode', ['Cash', 'NEFT/RTGS', 'UPI', 'Cheque'])->default('Cash');
                $table->string('reference_no', 80)->nullable();
                $table->date('payment_date');
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('supplier_payments', 'created_by')) {
            Schema::table('supplier_payments', function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->after('notes')
                    ->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('supplier_payments', 'created_by')) {
            Schema::table('supplier_payments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by');
            });
        }
        if (Schema::hasColumn('suppliers', 'bank_details')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->dropColumn('bank_details');
            });
        }
    }
};