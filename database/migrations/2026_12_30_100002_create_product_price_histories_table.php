<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
            $table->decimal('old_purchase_price', 12, 2)->default(0);
            $table->decimal('new_purchase_price', 12, 2)->default(0);
            $table->decimal('old_retail_price', 12, 2)->default(0);
            $table->decimal('new_retail_price', 12, 2)->default(0);
            $table->decimal('old_wholesale_price', 12, 2)->default(0);
            $table->decimal('new_wholesale_price', 12, 2)->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_price_histories');
    }
};