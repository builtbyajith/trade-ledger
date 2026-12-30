<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        Gate::authorize('manage-reports');

        $fromDate = $request->query('from', now()->startOfMonth()->toDateString());
        $toDate = $request->query('to', now()->toDateString());

        $gstr1 = $reports->getGstr1Rows($fromDate, $toDate);
        $gstr2b = $reports->getGstr2bRows($fromDate, $toDate);

        return view('reports.index', compact('fromDate', 'toDate', 'gstr1', 'gstr2b'));
    }

    public function exportGstr1Csv(Request $request, ReportService $reports): StreamedResponse
    {
        Gate::authorize('manage-reports');

        $fromDate = $request->query('from', now()->startOfMonth()->toDateString());
        $toDate = $request->query('to', now()->toDateString());
        $rows = $reports->getGstr1Rows($fromDate, $toDate);
        $filename = "GSTR1_{$fromDate}_to_{$toDate}.csv";

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Doc Type',
                'Buyer GSTIN',
                'Buyer Name',
                'Place of Supply',
                'Invoice / CN No',
                'Date',
                'Taxable Value',
                'CGST',
                'SGST',
                'IGST',
                'Invoice Value',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['doc_type'],
                    $row['buyer_gstin'],
                    $row['buyer_name'],
                    $row['place_of_supply'],
                    $row['doc_no'],
                    $row['doc_date'],
                    number_format($row['taxable_value'], 2, '.', ''),
                    number_format($row['cgst'], 2, '.', ''),
                    number_format($row['sgst'], 2, '.', ''),
                    number_format($row['igst'], 2, '.', ''),
                    number_format($row['invoice_value'], 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportGstr2bCsv(Request $request, ReportService $reports): StreamedResponse
    {
        Gate::authorize('manage-reports');

        $fromDate = $request->query('from', now()->startOfMonth()->toDateString());
        $toDate = $request->query('to', now()->toDateString());
        $rows = $reports->getGstr2bRows($fromDate, $toDate);
        $filename = "GSTR2B_ITC_{$fromDate}_to_{$toDate}.csv";

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Doc Type',
                'Supplier GSTIN',
                'Supplier Name',
                'State Code',
                'Invoice / DN No',
                'Date',
                'Taxable Value',
                'CGST ITC',
                'SGST ITC',
                'IGST ITC',
                'Total ITC',
                'Grand Total',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['doc_type'],
                    $row['supplier_gstin'],
                    $row['supplier_name'],
                    $row['state_code'],
                    $row['invoice_no'],
                    $row['invoice_date'],
                    number_format($row['taxable_value'], 2, '.', ''),
                    number_format($row['cgst_itc'], 2, '.', ''),
                    number_format($row['sgst_itc'], 2, '.', ''),
                    number_format($row['igst_itc'], 2, '.', ''),
                    number_format($row['total_itc'], 2, '.', ''),
                    number_format($row['grand_total'], 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}