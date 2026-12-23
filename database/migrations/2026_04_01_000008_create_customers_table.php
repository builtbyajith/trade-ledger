<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20)->nullable()->index();
            $table->string('gstin', 15)->nullable()->index();
            $table->char('state_code', 2)->default('33');
            $table->string('state_name')->default('Tamil Nadu');
            $table->text('address')->nullable();
            $table->enum('customer_type', ['retail', 'wholesale', 'contractor'])->default('retail');
            $table->decimal('credit_limit', 12, 2)->default(0.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};