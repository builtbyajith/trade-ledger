<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_no }} ({{ $paperWidth }})</title>
    <style>
        @page {
            size: {{ $paperWidth }} auto;
            margin: 2mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "Courier New", Courier, monospace;
            font-size: {{ $paperWidth === '58mm' ? '9.5px' : '11px' }};
            line-height: 1.3;
            width: {{ $paperWidth }};
            margin: 0 auto;
            padding: 2mm;
            color: #000;
        }
        .no-print {
            margin-bottom: 6px;
            padding: 4px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            font-family: Arial, sans-serif;
            font-size: 10px;
            text-align: center;
        }
        .no-print button {
            background: #059669;
            color: #fff;
            border: none;
            padding: 3px 8px;
            border-radius: 3px;
            cursor: pointer;
            font-weight: bold;
        }
        .no-print a {
            color: #1d4ed8;
            text-decoration: none;
            margin: 0 3px;
        }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        hr {
            border: none;
            border-top: 1px dashed #000;
            margin: 4px 0;
        }
        .row {
            display: flex;
            justify-content: space-between;
            gap: 4px;
        }
        .item-name {
            font-weight: bold;
            margin-top: 2px;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body onload="{{ $autoPrint ? 'window.print()' : '' }}">

    <!-- Screen-Only Switcher -->
    <div class="no-print">
        <button type="button" onclick="window.print()">Print {{ $paperWidth }}</button>
        <div style="margin-top: 4px;">
            <a href="?format=a4">A4</a> |
            <a href="?format=a5">A5</a> |
            <a href="?format=thermal_80mm">80mm</a> |
            <a href="?format=thermal_58mm">58mm</a>
        </div>
    </div>

    <!-- Shop Header -->
    <div class="center">
        <div class="bold" style="font-size: {{ $paperWidth === '58mm' ? '12px' : '14px' }};">
            {{ $settings->shop_name }}
        </div>
        <div>{{ $settings->address }}</div>
        <div>Ph: {{ $settings->phone }}</div>
        @if($settings->gstin)
            <div>GSTIN: {{ $settings->gstin }}</div>
        @endif
    </div>

    <hr>

    <!-- Document Meta -->
    <div class="center bold">
        {{ $invoice->doc_type === 'tax_invoice' ? 'TAX INVOICE' : 'ESTIMATE / CHALLAN' }}
    </div>
    <div>No: {{ $invoice->invoice_no }}</div>
    <div>Date: {{ $invoice->invoice_date->format('d/m/Y') }}</div>
    <div>Cust: {{ $invoice->customer_name }}</div>
    @if($invoice->customer_gstin)
        <div>GSTIN: {{ $invoice->customer_gstin }}</div>
    @endif
    <div>POS: {{ $invoice->place_of_supply_code }}</div>
    @if($invoice->eway_bill_no)
        <div>E-Way: {{ $invoice->eway_bill_no }}</div>
    @endif
    @if($invoice->vehicle_no)
        <div>Veh: {{ $invoice->vehicle_no }}</div>
    @endif

    <hr>

    <!-- Line Items -->
    @foreach($invoice->items as $item)
        <div class="item-name">{{ $item->product_name }}</div>
        <div class="row">
            <span>{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }} {{ $item->unit_used }} x {{ number_format($item->unit_price, 2) }}</span>
            <span>{{ number_format($item->line_total, 2) }}</span>
        </div>
    @endforeach

    <hr>

    <!-- Totals -->
    <div class="row">
        <span>Taxable</span>
        <span>{{ number_format($invoice->taxable_total, 2) }}</span>
    </div>
    @if($invoice->place_of_supply_code === $settings->state_code)
        <div class="row">
            <span>CGST</span>
            <span>{{ number_format($invoice->cgst_total, 2) }}</span>
        </div>
        <div class="row">
            <span>SGST</span>
            <span>{{ number_format($invoice->sgst_total, 2) }}</span>
        </div>
    @else
        <div class="row">
            <span>IGST</span>
            <span>{{ number_format($invoice->igst_total, 2) }}</span>
        </div>
    @endif
    @if((float) $invoice->freight_loading_charges > 0)
        <div class="row">
            <span>Freight</span>
            <span>{{ number_format($invoice->freight_loading_charges, 2) }}</span>
        </div>
    @endif
    <div class="row">
        <span>Round Off</span>
        <span>{{ number_format($invoice->round_off, 2) }}</span>
    </div>

    <hr>

    <div class="row bold" style="font-size: {{ $paperWidth === '58mm' ? '12px' : '14px' }};">
        <span>TOTAL</span>
        <span>Rs.{{ number_format($invoice->grand_total, 2) }}</span>
    </div>
    <div class="row">
        <span>Paid</span>
        <span>{{ number_format($invoice->paid_amount, 2) }}</span>
    </div>
    @if((float) $invoice->balance_due > 0)
        <div class="row bold">
            <span>Balance Due</span>
            <span>{{ number_format($invoice->balance_due, 2) }}</span>
        </div>
    @endif

    <hr>

    <div class="center">
        <div>Thank you! Visit again.</div>
    </div>

</body>
</html>