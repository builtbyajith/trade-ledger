<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indian_states', function (Blueprint $table) {
            $table->id();
            $table->char('code', 2)->unique(); // GST state code e.g. 33
            $table->string('name', 100);
            $table->boolean('is_union_territory')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indian_states');
    }
};