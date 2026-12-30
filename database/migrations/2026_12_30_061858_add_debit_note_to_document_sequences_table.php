<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE `document_sequences` MODIFY `doc_type` ENUM('tax_invoice', 'estimate', 'credit_note', 'debit_note') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `document_sequences` MODIFY `doc_type` ENUM('tax_invoice', 'estimate', 'credit_note') NOT NULL");
    }
};