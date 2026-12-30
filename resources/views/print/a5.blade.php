<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_no }} (A5 Landscape)</title>
    <style>
        @page {
            size: A5 landscape;
            margin: 8mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5px;
            line-height: 1.25;
            color: #111;
            margin: 0;
            padding: 0;
        }
        .no-print {
            margin-bottom: 8px;
            padding: 6px 10px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .no-print button {
            background: #059669;
            color: #fff;
            border: none;
            padding: 4px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        .no-print a {
            color: #1d4ed8;
            text-decoration: none;
            margin-left: 8px;
        }
        .sheet {
            width: 100%;
            border: 1px solid #222;
            padding: 6px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #333;
            padding: 3px 4px;
            vertical-align: top;
        }
        th {
            background: #f3f4f6;
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.2px;
        }
        .no-border td {
            border: none;
            padding: 1px 2px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: "Courier New", Courier, monospace; }
        .bold { font-weight: bold; }
        .header-title {
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }
        .shop-name {
            font-size: 13px;
            font-weight: bold;
            text-align: center;
        }
        .shop-meta {
            text-align: center;
            font-size: 8.5px;
            margin-bottom: 5px;
        }
        @media print {
            .no-print { display: none !important; }
            .sheet { border: 1px solid #000; }
        }
    </style>
</head>
<body onload="{{ $autoPrint ? 'window.print()' : '' }}">

    <!-- Screen-Only Print Switcher -->
    <div class="no-print">
        <div>
            <button type="button" onclick="window.print()">Print A5 Landscape</button>
            <a href="?format=a4">Switch to A4</a>
            <a href="?format=thermal_80mm">Switch to Thermal 80mm</a>
            <a href="?format=thermal_58mm">Switch to Thermal 58mm</a>
        </div>
        <div class="mono">{{ $invoice->invoice_no }}</div>
    </div>

    <div class="sheet">
        <!-- Title & Shop Header -->
        <div class="header-title">
            {{ $invoice->doc_type === 'tax_invoice' ? 'TAX INVOICE' : 'ESTIMATE / DELIVERY CHALLAN' }}
        </div>
        <div class="shop-name">{{ $settings->shop_name }}</div>
        <div class="shop-meta">
            {{ $settings->address }} | Ph: {{ $settings->phone }}<br>
            <strong>GSTIN:</strong> <span class="mono">{{ $settings->gstin ?: 'N/A' }}</span> |
            <strong>State:</strong> {{ $settings->state_name }} ({{ $settings->state_code }})
        </div>

        <!-- Buyer & Document Meta -->
        <table>
            <tr>
                <td style="width: 56%;">
                    <span class="bold">Buyer:</span> {{ $invoice->customer_name }}<br>
                    <span class="bold">GSTIN:</span>
                    <span class="mono">{{ $invoice->customer_gstin ?: 'Unregistered (B2C)' }}</span> |
                    <span class="bold">POS:</span> {{ $invoice->place_of_supply_code }}
                </td>
                <td style="width: 44%;">
                    <span class="bold">{{ $invoice->doc_type === 'tax_invoice' ? 'Invoice No:' : 'Doc No:' }}</span>
                    <span class="mono bold">{{ $invoice->invoice_no }}</span>
                    &nbsp;|&nbsp;
                    <span class="bold">Date:</span> {{ $invoice->invoice_date->format('d-m-Y') }}<br>
                    @if($invoice->eway_bill_no || $invoice->vehicle_no)
                        @if($invoice->eway_bill_no)
                            <span class="bold">E-Way:</span> <span class="mono">{{ $invoice->eway_bill_no }}</span>
                        @endif
                        @if($invoice->vehicle_no)
                            &nbsp;|&nbsp;<span class="bold">Veh:</span> <span class="mono">{{ $invoice->vehicle_no }}</span>
                        @endif
                    @else
                        <span class="bold">Mode:</span> {{ ucfirst($invoice->billing_mode) }}
                        &nbsp;|&nbsp;
                        <span class="bold">Status:</span> {{ ucfirst($invoice->payment_status) }}
                    @endif
                    <span class="bold">{{ $invoice->doc_type === 'tax_invoice' ? 'Invoice No:' : 'Doc No:' }}</span>
                    <span class="mono bold">{{ $invoice->invoice_no }}</span>
                    &nbsp;|&nbsp;
                    <span class="bold">Date:</span> {{ $invoice->invoice_date->format('d-m-Y') }}<br>
                    <span class="bold">Mode:</span> {{ ucfirst($invoice->billing_mode) }}
                    &nbsp;|&nbsp;
                    <span class="bold">Status:</span> {{ ucfirst($invoice->payment_status) }}
                    @if($invoice->eway_bill_no || $invoice->vehicle_no || $invoice->distance_km)
                        <br>
                        @if($invoice->eway_bill_no)
                            <span class="bold">E-Way:</span> <span class="mono">{{ $invoice->eway_bill_no }}</span>
                        @endif
                        @if($invoice->vehicle_no)
                            &nbsp;|&nbsp;<span class="bold">Veh:</span> <span class="mono">{{ $invoice->vehicle_no }}</span>
                        @endif
                        @if($invoice->distance_km)
                            &nbsp;|&nbsp;<span class="bold">Dist:</span> <span class="mono">{{ $invoice->distance_km }} km</span>
                        @endif
                    @endif
                </td>
            </tr>
        </table>

        <!-- Line Items -->
        <table style="margin-top: 4px;">
            <thead>
                <tr>
                    <th style="width: 4%;">#</th>
                    <th style="width: 28%;">Item Description</th>
                    <th style="width: 8%;">HSN</th>
                    <th style="width: 9%;" class="text-right">Qty</th>
                    <th style="width: 8%;">Unit</th>
                    <th style="width: 9%;" class="text-right">Rate</th>
                    <th style="width: 9%;" class="text-right">Taxable</th>
                    <th style="width: 6%;" class="text-right">GST%</th>
                    @if($invoice->place_of_supply_code === $settings->state_code)
                        <th style="width: 9%;" class="text-right">CGST+SGST</th>
                    @else
                        <th style="width: 9%;" class="text-right">IGST</th>
                    @endif
                    <th style="width: 10%;" class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $i => $item)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td>{{ $item->product_name }}</td>
                        <td class="mono text-center">{{ $item->hsn_code }}</td>
                        <td class="mono text-right">{{ number_format($item->quantity, 3) }}</td>
                        <td>{{ $item->unit_used }}</td>
                        <td class="mono text-right">{{ number_format($item->unit_price, 2) }}</td>
                        <td class="mono text-right">{{ number_format($item->taxable_value, 2) }}</td>
                        <td class="mono text-right">{{ number_format($item->gst_rate, 0) }}%</td>
                        @if($invoice->place_of_supply_code === $settings->state_code)
                            <td class="mono text-right">{{ number_format($item->cgst_amount + $item->sgst_amount, 2) }}</td>
                        @else
                            <td class="mono text-right">{{ number_format($item->igst_amount, 2) }}</td>
                        @endif
                        <td class="mono text-right bold">{{ number_format($item->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Footer Totals & Bank Details -->
        <table style="margin-top: 4px;">
            <tr>
                <td style="width: 58%;">
                    @if($settings->bank_name || $settings->account_no || $settings->upi_id)
                        <div class="bold" style="margin-bottom: 2px;">Bank & UPI Details</div>
                        @if($settings->bank_name)
                            Bank: {{ $settings->bank_name }} |
                        @endif
                        @if($settings->account_no)
                            A/C: <span class="mono">{{ $settings->account_no }}</span> |
                        @endif
                        @if($settings->ifsc_code)
                            IFSC: <span class="mono">{{ $settings->ifsc_code }}</span>
                        @endif
                        @if($settings->upi_id)
                            <br>UPI: <span class="mono">{{ $settings->upi_id }}</span>
                        @endif
                    @endif
                    <div style="margin-top: 6px; font-size: 8px; color: #444;">
                        Goods once sold will be taken back only via Credit Note as per store policy. Subject to local jurisdiction.
                    </div>
                </td>
                <td style="width: 42%; padding: 2px 4px;">
                    <table class="no-border" style="font-size: 9px;">
                        <tr>
                            <td>Taxable Value</td>
                            <td class="mono text-right">₹{{ number_format($invoice->taxable_total, 2) }}</td>
                        </tr>
                        @if($invoice->place_of_supply_code === $settings->state_code)
                            <tr>
                                <td>CGST / SGST</td>
                                <td class="mono text-right">
                                    ₹{{ number_format($invoice->cgst_total, 2) }} + ₹{{ number_format($invoice->sgst_total, 2) }}
                                </td>
                            </tr>
                        @else
                            <tr>
                                <td>IGST</td>
                                <td class="mono text-right">₹{{ number_format($invoice->igst_total, 2) }}</td>
                            </tr>
                        @endif
                        @if((float) $invoice->freight_loading_charges > 0)
                            <tr>
                                <td>Freight / Loading</td>
                                <td class="mono text-right">₹{{ number_format($invoice->freight_loading_charges, 2) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td>Round Off</td>
                            <td class="mono text-right">₹{{ number_format($invoice->round_off, 2) }}</td>
                        </tr>
                        <tr style="border-top: 1px solid #333;">
                            <td class="bold" style="font-size: 10.5px; padding-top: 3px;">GRAND TOTAL</td>
                            <td class="mono bold text-right" style="font-size: 11px; padding-top: 3px;">
                                ₹{{ number_format($invoice->grand_total, 2) }}
                            </td>
                        </tr>
                        <tr>
                            <td style="font-size: 8.5px;">Paid: ₹{{ number_format($invoice->paid_amount, 2) }}</td>
                            <td class="mono text-right" style="font-size: 8.5px;">
                                Due: ₹{{ number_format($invoice->balance_due, 2) }}
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Signatures -->
        <table class="no-border" style="margin-top: 12px; font-size: 8.5px;">
            <tr>
                <td style="width: 50%;">Customer Signature</td>
                <td style="width: 50%;" class="text-right">For <strong>{{ $settings->shop_name }}</strong> (Authorised Signatory)</td>
            </tr>
        </table>
    </div>
</body>
</html>