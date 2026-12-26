<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\ShopSetting;

class PrintService
{
    public const INVOICE_FORMATS = ['a4', 'a5', 'thermal_80mm', 'thermal_58mm'];
    public const LABEL_FORMATS = ['thermal_50x25', 'thermal_38x25_2up', 'a4_sticker_sheet'];

    /**
     * Resolve the effective invoice print format, respecting an optional manual override.
     */
    public function resolveInvoiceFormat(Invoice $invoice, ShopSetting $settings, ?string $requestedFormat = null): string
    {
        if ($requestedFormat && in_array($requestedFormat, self::INVOICE_FORMATS, true)) {
            return $requestedFormat;
        }

        return $invoice->billing_mode === 'wholesale'
            ? $settings->default_wholesale_format
            : $settings->default_retail_format;
    }

    /**
     * Map a resolved invoice format to its Blade template and layout metadata.
     */
    public function getInvoicePrintConfig(string $format): array
    {
        return match ($format) {
            'a5' => [
                'format' => 'a5',
                'view' => 'print.a5',
                'paper_width' => '210mm',
                'label' => 'A5 Landscape',
            ],
            'thermal_80mm' => [
                'format' => 'thermal_80mm',
                'view' => 'print.thermal',
                'paper_width' => '80mm',
                'label' => 'Thermal 80mm',
            ],
            'thermal_58mm' => [
                'format' => 'thermal_58mm',
                'view' => 'print.thermal',
                'paper_width' => '58mm',
                'label' => 'Thermal 58mm',
            ],
            default => [
                'format' => 'a4',
                'view' => 'print.a4',
                'paper_width' => '210mm',
                'label' => 'A4 Portrait',
            ],
        };
    }

    /**
     * Resolve the effective barcode label format, falling back to shop settings.
     */
    public function resolveLabelFormat(ShopSetting $settings, ?string $requestedFormat = null): string
    {
        if ($requestedFormat && in_array($requestedFormat, self::LABEL_FORMATS, true)) {
            return $requestedFormat;
        }

        return $settings->label_format ?: 'thermal_50x25';
    }

    /**
     * Return barcode label dimension metadata for rendering or UI dropdowns.
     */
    public function getLabelFormatOptions(): array
    {
        return [
            'thermal_50x25' => [
                'label' => 'Thermal Label 50×25mm (1-up)',
                'width_mm' => 50,
                'height_mm' => 25,
                'columns' => 1,
            ],
            'thermal_38x25_2up' => [
                'label' => 'Thermal Label 38×25mm (2-up)',
                'width_mm' => 78,
                'height_mm' => 25,
                'columns' => 2,
            ],
            'a4_sticker_sheet' => [
                'label' => 'A4 Sticker Sheet (4 columns)',
                'width_mm' => 210,
                'height_mm' => 297,
                'columns' => 4,
            ],
        ];
    }
}