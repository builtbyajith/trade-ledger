<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $cat = fn (string $name) => Category::where('name', $name)->firstOrFail()->id;

        $products = [
            [
                'category_id' => $cat('Pipes'),
                'name' => 'UPVC Pipe 1 Inch (3m Length)',
                'sku' => 'PVC-PIPE-1IN',
                'barcode' => '890100000001',
                'hsn_code' => '3917',
                'gst_rate' => 18.00,
                'base_unit' => 'Length',
                'secondary_unit' => 'Bundle',
                'conversion_factor' => 10.000,
                'purchase_price' => 210.00,
                'retail_price' => 280.00,
                'wholesale_price' => 250.00,
                'is_tax_inclusive' => true,
                'current_stock' => 120.000,
                'low_stock_alert_qty' => 20.000,
            ],
            [
                'category_id' => $cat('Fittings'),
                'name' => 'CPVC Elbow 3/4 Inch',
                'sku' => 'CPVC-ELB-34',
                'barcode' => '890100000002',
                'hsn_code' => '3917',
                'gst_rate' => 18.00,
                'base_unit' => 'Piece',
                'secondary_unit' => 'Box',
                'conversion_factor' => 25.000,
                'purchase_price' => 14.00,
                'retail_price' => 22.00,
                'wholesale_price' => 18.00,
                'is_tax_inclusive' => true,
                'current_stock' => 500.000,
                'low_stock_alert_qty' => 50.000,
            ],
            [
                'category_id' => $cat('Water Tanks'),
                'name' => '3-Layer Overhead Water Tank 1000L',
                'sku' => 'TANK-1000L-3L',
                'barcode' => '890100000003',
                'hsn_code' => '3925',
                'gst_rate' => 18.00,
                'base_unit' => 'Piece',
                'secondary_unit' => null,
                'conversion_factor' => 1.000,
                'purchase_price' => 4200.00,
                'retail_price' => 5200.00,
                'wholesale_price' => 4800.00,
                'is_tax_inclusive' => true,
                'current_stock' => 12.000,
                'low_stock_alert_qty' => 3.000,
            ],
            [
                'category_id' => $cat('Adhesives'),
                'name' => 'UPVC Solvent Cement 250ml',
                'sku' => 'ADH-UPVC-250',
                'barcode' => '890100000004',
                'hsn_code' => '3506',
                'gst_rate' => 18.00,
                'base_unit' => 'Piece',
                'secondary_unit' => 'Box',
                'conversion_factor' => 12.000,
                'purchase_price' => 95.00,
                'retail_price' => 135.00,
                'wholesale_price' => 115.00,
                'is_tax_inclusive' => true,
                'current_stock' => 60.000,
                'low_stock_alert_qty' => 12.000,
            ],
            [
                'category_id' => $cat('Fasteners'),
                'name' => 'GI Wire Nails 2 Inch',
                'sku' => 'NAIL-GI-2IN',
                'barcode' => '890100000005',
                'hsn_code' => '7318',
                'gst_rate' => 18.00,
                'base_unit' => 'Kg',
                'secondary_unit' => 'Bag',
                'conversion_factor' => 50.000,
                'purchase_price' => 78.00,
                'retail_price' => 110.00,
                'wholesale_price' => 92.00,
                'is_tax_inclusive' => true,
                'current_stock' => 150.000,
                'low_stock_alert_qty' => 25.000,
            ],
            [
                'category_id' => $cat('Sanitaryware'),
                'name' => 'Brass Bib Cock 1/2 Inch',
                'sku' => 'SAN-BIB-12',
                'barcode' => '890100000006',
                'hsn_code' => '8481',
                'gst_rate' => 18.00,
                'base_unit' => 'Piece',
                'secondary_unit' => 'Box',
                'conversion_factor' => 10.000,
                'purchase_price' => 280.00,
                'retail_price' => 420.00,
                'wholesale_price' => 350.00,
                'is_tax_inclusive' => true,
                'current_stock' => 40.000,
                'low_stock_alert_qty' => 8.000,
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(['sku' => $product['sku']], $product);
        }
    }
}