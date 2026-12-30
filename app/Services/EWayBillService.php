<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\ShopSetting;

class EWayBillService
{
    public function requiresEwayBill(float $grandTotal, ?string $posCode, ShopSetting $settings): bool
    {
        $effectivePos = $posCode ?: $settings->state_code;

        if ($effectivePos !== $settings->state_code) {
            return $grandTotal > (float) $settings->eway_inter_state_limit; // ₹50,000 default
        }

        $limit = $settings->eway_intra_use_50k
            ? 50000.00
            : (float) $settings->eway_intra_state_limit; // ₹1,00,000 TN default

        return $grandTotal > $limit;
    }

    public function buildNicJson(Invoice $invoice, ShopSetting $settings): array
    {
        $itemList = [];
        $isIntra = ($invoice->place_of_supply_code === $settings->state_code);
        foreach ($invoice->items as $idx => $item) {
            $itemList[] = [
                'itemNo' => $idx + 1,
                'productName' => $item->product_name,
                'productDesc' => $item->product_name,
                'hsnCode' => (int) $item->hsn_code,
                'quantity' => (float) $item->quantity,
                'qtyUnit' => strtoupper(substr($item->unit_used, 0, 3)),
                'taxableAmount' => (float) $item->taxable_value,
                'sgstRate' => $isIntra ? (float) ($item->gst_rate / 2) : 0,
                'cgstRate' => $isIntra ? (float) ($item->gst_rate / 2) : 0,
                'igstRate' => ! $isIntra ? (float) $item->gst_rate : 0,
                'cessRate' => 0,
            ];
        }

        $freight = (float) $invoice->freight_loading_charges;
        $freightTaxed = (float) $invoice->freight_gst_rate > 0;
        $totalValue = round((float) $invoice->taxable_total + ($freightTaxed ? $freight : 0.0), 2);
        $otherValue = round(($freightTaxed ? 0.0 : $freight) + (float) $invoice->round_off, 2);

        return [
            'version' => '1.0.04',
            'billLists' => [[
                'userGstin' => $settings->gstin,
                'supplyType' => 'O',
                'subSupplyType' => 1,
                'docType' => 'INV',
                'docNo' => $invoice->invoice_no,
                'docDate' => $invoice->invoice_date->format('d/m/Y'),
                'transType' => 1,
                'fromGstin' => $settings->gstin,
                'fromTrdName' => $settings->shop_name,
                'fromAddr1' => $settings->address,
                'fromStateCode' => (int) $settings->state_code,
                'actFromStateCode' => (int) $settings->state_code,
                'toGstin' => $invoice->customer_gstin ?: 'URP',
                'toTrdName' => $invoice->customer_name,
                'toStateCode' => (int) $invoice->place_of_supply_code,
                'actToStateCode' => (int) $invoice->place_of_supply_code,
                'totalValue' => $totalValue,
                'cgstValue' => (float) $invoice->cgst_total,
                'sgstValue' => (float) $invoice->sgst_total,
                'igstValue' => (float) $invoice->igst_total,
                'otherValue' => $otherValue,
                'totInvValue' => (float) $invoice->grand_total,
                'transMode' => 1, // Road
                'transDistance' => (int) ($invoice->distance_km ?: 0),
                'transporterName' => $invoice->transporter_name ?? '',
                'transporterId' => $invoice->transporter_id ?? '',
                'vehicleNo' => strtoupper(str_replace(' ', '', $invoice->vehicle_no ?? '')),
                'vehicleType' => 'R',
                'itemList' => $itemList,
            ]],
        ];
    }
}