<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->decimal('damaged_qty', 10, 3)->default(0)->after('quantity');
            $table->decimal('accepted_qty', 10, 3)->default(0)->after('damaged_qty');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn(['damaged_qty', 'accepted_qty']);
        });
    }
};