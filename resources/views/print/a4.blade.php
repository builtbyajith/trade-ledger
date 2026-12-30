<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_no }} (A4 Tax Invoice)</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            line-height: 1.35;
            color: #111;
            margin: 0;
            padding: 0;
        }
        .no-print {
            margin-bottom: 10px;
            padding: 8px 12px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .no-print button {
            background: #059669;
            color: #fff;
            border: none;
            padding: 5px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        .no-print a {
            color: #1d4ed8;
            text-decoration: none;
            margin-left: 10px;
        }
        .sheet {
            width: 100%;
            border: 1px solid #222;
            padding: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #333;
            padding: 5px 6px;
            vertical-align: top;
        }
        th {
            background: #f3f4f6;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .no-border td {
            border: none;
            padding: 2px 4px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: "Courier New", Courier, monospace; }
        .bold { font-weight: bold; }
        .header-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 0.8px;
            margin-bottom: 4px;
            text-decoration: underline;
        }
        .shop-name {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
        }
        .shop-meta {
            text-align: center;
            font-size: 10.5px;
            margin-bottom: 8px;
        }
        .section-gap {
            margin-top: 8px;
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
            <button type="button" onclick="window.print()">Print A4 Invoice</button>
            <a href="?format=a5">Switch to A5 Landscape</a>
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
            {{ $settings->address }}<br>
            Ph: {{ $settings->phone }} |
            <strong>GSTIN:</strong> <span class="mono">{{ $settings->gstin ?: 'N/A' }}</span> |
            <strong>State:</strong> {{ $settings->state_name }} ({{ $settings->state_code }})
        </div>

        <!-- Buyer & Document Meta -->
        <table>
            <tr>
                <td style="width: 55%;">
                    <div class="bold" style="margin-bottom: 2px; font-size: 10px; color: #444;">BUYER / BILL TO</div>
                    <div class="bold" style="font-size: 12px;">{{ $invoice->customer_name }}</div>
                    @if($invoice->customer?->address)
                        <div>{{ $invoice->customer->address }}</div>
                    @endif
                    @if($invoice->customer?->phone)
                        <div>Ph: <span class="mono">{{ $invoice->customer->phone }}</span></div>
                    @endif
                    <div style="margin-top: 2px;">
                        <span class="bold">GSTIN:</span>
                        <span class="mono">{{ $invoice->customer_gstin ?: 'Unregistered (B2C)' }}</span>
                    </div>
                    <div>
                        <span class="bold">Place of Supply:</span> {{ $invoice->place_of_supply_code }}
                    </div>
                </td>
                <td style="width: 45%;">
                    <table class="no-border" style="font-size: 10.5px;">
                        <tr>
                            <td class="bold" style="width: 45%;">
                                {{ $invoice->doc_type === 'tax_invoice' ? 'Invoice No:' : 'Document No:' }}
                            </td>
                            <td class="mono bold">{{ $invoice->invoice_no }}</td>
                        </tr>
                        <tr>
                            <td class="bold">Date:</td>
                            <td class="mono">{{ $invoice->invoice_date->format('d-m-Y') }}</td>
                        </tr>
                        <tr>
                            <td class="bold">Billing Mode:</td>
                            <td>{{ ucfirst($invoice->billing_mode) }}</td>
                        </tr>
                        <tr>
                            <td class="bold">Payment Status:</td>
                            <td>{{ ucfirst($invoice->payment_status) }}</td>
                        </tr>
                        @if($invoice->eway_bill_no)
                            <tr>
                                <td class="bold">E-Way Bill No:</td>
                                <td class="mono">{{ $invoice->eway_bill_no }}</td>
                            </tr>
                        @endif
                        @if($invoice->vehicle_no)
                            <tr>
                                <td class="bold">Vehicle No:</td>
                                <td class="mono">{{ $invoice->vehicle_no }}</td>
                            </tr>
                        @endif
                        @if($invoice->transporter_name)
                            <tr>
                                <td class="bold">Transporter:</td>
                                <td>{{ $invoice->transporter_name }}</td>
                            </tr>
                        @endif
                        @if($invoice->transporter_id)
                            <tr>
                                <td class="bold">Transporter ID:</td>
                                <td class="mono">{{ $invoice->transporter_id }}</td>
                            </tr>
                        @endif
                        @if($invoice->distance_km)
                            <tr>
                                <td class="bold">Distance:</td>
                                <td class="mono">{{ $invoice->distance_km }} km</td>
                            </tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>

        <!-- Line Items -->
        <table class="section-gap">
            <thead>
                <tr>
                    <th style="width: 4%;">#</th>
                    <th style="width: 30%;">Item Description</th>
                    <th style="width: 8%;">HSN</th>
                    <th style="width: 8%;" class="text-right">Qty</th>
                    <th style="width: 7%;">Unit</th>
                    <th style="width: 9%;" class="text-right">Rate</th>
                    <th style="width: 9%;" class="text-right">Taxable</th>
                    <th style="width: 5%;" class="text-right">GST%</th>
                    @if($invoice->place_of_supply_code === $settings->state_code)
                        <th style="width: 5%;" class="text-right">CGST</th>
                        <th style="width: 5%;" class="text-right">SGST</th>
                    @else
                        <th style="width: 10%;" class="text-right">IGST</th>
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
                        <td class="mono text-right">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}</td>
                        <td>{{ $item->unit_used }}</td>
                        <td class="mono text-right">{{ number_format($item->unit_price, 2) }}</td>
                        <td class="mono text-right">{{ number_format($item->taxable_value, 2) }}</td>
                        <td class="mono text-right">{{ number_format($item->gst_rate, 0) }}%</td>
                        @if($invoice->place_of_supply_code === $settings->state_code)
                            <td class="mono text-right">{{ number_format($item->cgst_amount, 2) }}</td>
                            <td class="mono text-right">{{ number_format($item->sgst_amount, 2) }}</td>
                        @else
                            <td class="mono text-right">{{ number_format($item->igst_amount, 2) }}</td>
                        @endif
                        <td class="mono text-right bold">{{ number_format($item->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Amount in Words & Totals -->
        <table class="section-gap">
            <tr>
                <td style="width: 58%;">
                    <div class="bold" style="font-size: 9.5px; color: #444;">AMOUNT IN WORDS</div>
                    <div class="bold" style="margin: 3px 0 8px 0;">
                        {{ $amountInWords ?? '' }}
                    </div>

                    @if($settings->bank_name || $settings->account_no || $settings->upi_id)
                        <div style="border-top: 1px dashed #666; padding-top: 6px; margin-top: 6px;">
                            <div class="bold" style="font-size: 9.5px; color: #444; margin-bottom: 2px;">BANK &amp; UPI DETAILS</div>
                            @if($settings->bank_name)
                                <div>Bank: <strong>{{ $settings->bank_name }}</strong></div>
                            @endif
                            @if($settings->account_no)
                                <div>A/C No: <span class="mono">{{ $settings->account_no }}</span>
                                    @if($settings->ifsc_code)
                                        | IFSC: <span class="mono">{{ $settings->ifsc_code }}</span>
                                    @endif
                                </div>
                            @endif
                            @if($settings->upi_id)
                                <div>UPI ID: <span class="mono">{{ $settings->upi_id }}</span></div>
                            @endif
                        </div>
                    @endif
                </td>
                <td style="width: 42%; padding: 4px 6px;">
                    <table class="no-border" style="font-size: 10.5px;">
                        <tr>
                            <td>Taxable Value</td>
                            <td class="mono text-right">₹{{ number_format($invoice->taxable_total, 2) }}</td>
                        </tr>
                        @if($invoice->place_of_supply_code === $settings->state_code)
                            <tr>
                                <td>CGST</td>
                                <td class="mono text-right">₹{{ number_format($invoice->cgst_total, 2) }}</td>
                            </tr>
                            <tr>
                                <td>SGST</td>
                                <td class="mono text-right">₹{{ number_format($invoice->sgst_total, 2) }}</td>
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
                        <tr style="border-top: 1px solid #222;">
                            <td class="bold" style="font-size: 12px; padding-top: 5px;">GRAND TOTAL</td>
                            <td class="mono bold text-right" style="font-size: 12.5px; padding-top: 5px;">
                                ₹{{ number_format($invoice->grand_total, 2) }}
                            </td>
                        </tr>
                        <tr>
                            <td style="padding-top: 4px;">Paid Amount</td>
                            <td class="mono text-right" style="padding-top: 4px;">₹{{ number_format($invoice->paid_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="bold">Balance Due</td>
                            <td class="mono bold text-right">₹{{ number_format($invoice->balance_due, 2) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Terms & Signatures -->
        <table class="no-border section-gap" style="font-size: 9.5px;">
            <tr>
                <td style="width: 60%; vertical-align: bottom;">
                    <div class="bold" style="margin-bottom: 2px;">Terms &amp; Conditions</div>
                    <div>1. Goods once sold will be taken back only via GST Credit Note as per store policy.</div>
                    <div>2. Interest @ 18% p.a. will be charged on overdue bills.</div>
                    <div>3. Subject to local jurisdiction only.</div>
                </td>
                <td style="width: 40%; text-align: right; padding-top: 32px;">
                    <div>For <strong>{{ $settings->shop_name }}</strong></div>
                    <div style="margin-top: 28px; border-top: 1px solid #333; display: inline-block; padding-top: 2px;">
                        Authorised Signatory
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>