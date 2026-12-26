<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ShopSetting;
use App\Services\NumberToWordsService;
use App\Services\PrintService;
use Illuminate\Http\Request;

class PrintController extends Controller
{
    public function show(
        Request $request,
        Invoice $invoice,
        PrintService $printService,
        NumberToWordsService $words
    ) {
        $invoice->load('items', 'customer');
        $settings = ShopSetting::firstOrFail();

        $format = $printService->resolveInvoiceFormat(
            $invoice,
            $settings,
            $request->query('format')
        );
        $config = $printService->getInvoicePrintConfig($format);

        return view($config['view'], [
            'invoice' => $invoice,
            'settings' => $settings,
            'paperWidth' => $config['paper_width'],
            'autoPrint' => $request->boolean('autoprint', false),
            'amountInWords' => $words->toIndianRupees($invoice->grand_total),
        ]);
    }
}