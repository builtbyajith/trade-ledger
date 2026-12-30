<?php

namespace App\Services;

class GstEngineService
{
    public const GSTIN_REGEX = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/';

    public function isValidGstin(?string $gstin): bool
    {
        return $gstin && preg_match(self::GSTIN_REGEX, strtoupper(trim($gstin))) === 1;
    }

    public function extractStateCode(?string $gstin, string $defaultState = '33'): string
    {
        if ($this->isValidGstin($gstin)) {
            return substr(strtoupper(trim($gstin)), 0, 2);
        }

        return $defaultState;
    }

    public function calculateInvoiceTotals(
        array $items,
        string $homeStateCode,
        string $placeOfSupplyCode,
        float $freightCharges = 0.0,
        bool $applyFreightGst = true
    ): array {
        $isIntraState = ($placeOfSupplyCode === $homeStateCode);
        $maxGstRate = 0.0;

        $taxableTotal = 0.0;
        $cgstTotal = 0.0;
        $sgstTotal = 0.0;
        $igstTotal = 0.0;
        $calculatedItems = [];

        foreach ($items as $item) {
            $qty = (float) $item['quantity'];
            $unitPrice = (float) $item['unit_price'];
            $gstRate = (float) $item['gst_rate'];
            $isInclusive = (bool) ($item['is_tax_inclusive'] ?? true);

            $maxGstRate = max($maxGstRate, $gstRate);
            $grossLine = round($qty * $unitPrice, 2);

            if ($isInclusive && $gstRate > 0) {
                $taxable = round($grossLine / (1 + ($gstRate / 100)), 2);
                $totalTax = round($grossLine - $taxable, 2);
            } else {
                $taxable = $grossLine;
                $totalTax = round($taxable * ($gstRate / 100), 2);
            }

            if ($isIntraState) {
                $cgst = round($totalTax / 2, 2);
                $sgst = round($totalTax - $cgst, 2);
                $igst = 0.00;
            } else {
                $cgst = 0.00;
                $sgst = 0.00;
                $igst = $totalTax;
            }

            $lineTotal = round($taxable + $cgst + $sgst + $igst, 2);

            $taxableTotal += $taxable;
            $cgstTotal += $cgst;
            $sgstTotal += $sgst;
            $igstTotal += $igst;

            $calculatedItems[] = array_merge($item, [
                'taxable_value' => $taxable,
                'cgst_amount' => $cgst,
                'sgst_amount' => $sgst,
                'igst_amount' => $igst,
                'line_total' => $lineTotal,
            ]);
        }

        // Composite supply rule: Freight taxed at highest item GST rate when enabled
        $freightCharges = max(0.0, round($freightCharges, 2));
        $freightGstRate = 0.00;
        $freightTax = 0.00;
        if ($freightCharges > 0 && $applyFreightGst && $maxGstRate > 0) {
            $freightGstRate = $maxGstRate;
            $freightTax = round($freightCharges * ($maxGstRate / 100), 2);
            if ($isIntraState) {
                $fCgst = round($freightTax / 2, 2);
                $fSgst = round($freightTax - $fCgst, 2);
                $cgstTotal += $fCgst;
                $sgstTotal += $fSgst;
            } else {
                $igstTotal += $freightTax;
            }
        }

        $rawGrandTotal = round($taxableTotal + $cgstTotal + $sgstTotal + $igstTotal + $freightCharges, 2);
        $grandTotal = round($rawGrandTotal, 0);
        $roundOff = round($grandTotal - $rawGrandTotal, 2);

        return [
            'items' => $calculatedItems,
            'taxable_total' => round($taxableTotal, 2),
            'cgst_total' => round($cgstTotal, 2),
            'sgst_total' => round($sgstTotal, 2),
            'igst_total' => round($igstTotal, 2),
            'freight_loading_charges' => $freightCharges,
            'freight_gst_rate' => $freightGstRate,
            'freight_tax' => $freightTax,
            'round_off' => $roundOff,
            'grand_total' => $grandTotal,
        ];
    }
}