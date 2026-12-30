<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `document_sequences` MODIFY `doc_type` ENUM('tax_invoice', 'estimate', 'credit_note', 'debit_note') NOT NULL");
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
            DB::statement("CREATE TABLE `document_sequences_new` (
                `id` integer primary key autoincrement not null,
                `fy_year` varchar(7) not null,
                `doc_type` varchar not null check (`doc_type` in ('tax_invoice', 'estimate', 'credit_note', 'debit_note')),
                `prefix` varchar(10) not null,
                `last_number` integer not null default '0',
                `created_at` datetime null,
                `updated_at` datetime null
            )");
            DB::statement('INSERT INTO `document_sequences_new` SELECT `id`, `fy_year`, `doc_type`, `prefix`, `last_number`, `created_at`, `updated_at` FROM `document_sequences`');
            DB::statement('DROP TABLE `document_sequences`');
            DB::statement('ALTER TABLE `document_sequences_new` RENAME TO `document_sequences`');
            DB::statement('CREATE UNIQUE INDEX `document_sequences_fy_year_doc_type_unique` ON `document_sequences` (`fy_year`, `doc_type`)');
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `document_sequences` MODIFY `doc_type` ENUM('tax_invoice', 'estimate', 'credit_note') NOT NULL");
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
            DB::statement("CREATE TABLE `document_sequences_old` (
                `id` integer primary key autoincrement not null,
                `fy_year` varchar(7) not null,
                `doc_type` varchar not null check (`doc_type` in ('tax_invoice', 'estimate', 'credit_note')),
                `prefix` varchar(10) not null,
                `last_number` integer not null default '0',
                `created_at` datetime null,
                `updated_at` datetime null
            )");
            DB::statement("INSERT INTO `document_sequences_old` SELECT `id`, `fy_year`, `doc_type`, `prefix`, `last_number`, `created_at`, `updated_at` FROM `document_sequences` WHERE `doc_type` != 'debit_note'");
            DB::statement('DROP TABLE `document_sequences`');
            DB::statement('ALTER TABLE `document_sequences_old` RENAME TO `document_sequences`');
            DB::statement('CREATE UNIQUE INDEX `document_sequences_fy_year_doc_type_unique` ON `document_sequences` (`fy_year`, `doc_type`)');
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }
};