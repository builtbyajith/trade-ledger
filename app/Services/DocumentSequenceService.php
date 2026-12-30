<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DocumentSequenceService
{
    public function getCurrentFy(?Carbon $date = null): string
    {
        $date ??= now();
        $year = $date->year;
        $startYear = $date->month >= 4 ? $year : $year - 1;
        $endYearShort = substr((string) ($startYear + 1), -2);

        return "{$startYear}-{$endYearShort}"; // e.g., 2026-27
    }

    public function nextNumber(string $docType, ?Carbon $date = null): array
    {
        $fy = $this->getCurrentFy($date);
        $shortFy = substr($fy, 2); // 26-27

        $prefix = match ($docType) {
            'tax_invoice' => $settings->invoice_prefix ?? 'INV',
            'estimate'    => $settings->estimate_prefix ?? 'EST',
            'credit_note' => $settings->credit_note_prefix ?? 'CN',
            'debit_note'  => $settings->debit_note_prefix ?? 'DN',
        };

        $seq = DB::table('document_sequences')
            ->where('fy_year', $fy)
            ->where('doc_type', $docType)
            ->lockForUpdate()
            ->first();

        if (! $seq) {
            $next = 1;
            DB::table('document_sequences')->insert([
                'fy_year' => $fy,
                'doc_type' => $docType,
                'prefix' => $prefix,
                'last_number' => $next,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $next = $seq->last_number + 1;
            DB::table('document_sequences')
                ->where('id', $seq->id)
                ->update(['last_number' => $next, 'updated_at' => now()]);
        }

        // Format: PVC/26-27/0001 (14 chars, <= 16 chars per GST law)
        $formatted = sprintf('%s/%s/%04d', $prefix, $shortFy, $next);

        return ['fy_year' => $fy, 'document_no' => $formatted];
    }
}