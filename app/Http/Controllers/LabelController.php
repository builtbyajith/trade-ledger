<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ShopSetting;
use App\Services\PrintService;
use Illuminate\Http\Request;
use Picqer\Barcode\BarcodeGeneratorSVG;

class LabelController extends Controller
{
    public function printLabels(Request $request, PrintService $printService)
    {
        $validated = $request->validate([
            'format' => 'nullable|in:thermal_50x25,thermal_38x25_2up,a4_sticker_sheet',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1|max:500',
        ]);

        $settings = ShopSetting::firstOrFail();
        $format = $printService->resolveLabelFormat($settings, $validated['format'] ?? null);
        $generator = new BarcodeGeneratorSVG();

        $labels = [];

        foreach ($validated['items'] as $entry) {
            $product = Product::find($entry['product_id']);
            if (! $product) {
                continue;
            }

            $code = $product->barcode ?: $product->sku;
            $svg = $generator->getBarcode($code, $generator::TYPE_CODE_128, 1.5, 34);
            $qty = max(1, (int) $entry['qty']);

            for ($i = 0; $i < $qty; $i++) {
                $labels[] = [
                    'name' => $product->name,
                    'sku' => $code,
                    'unit' => $product->base_unit,
                    'mrp' => number_format((float) $product->retail_price, 2),
                    'svg' => $svg,
                ];
            }
        }

        return view('labels.print', [
            'labels' => $labels,
            'format' => $format,
            'shopName' => $settings->shop_name,
        ]);
    }
}