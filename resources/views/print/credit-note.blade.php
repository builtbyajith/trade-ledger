<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $creditNote->credit_note_no }} (GST Credit Note - A4)</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        * { box-sizing: border-box; }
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
            background: #e11d48;
            color: #fff;
            border: none;
            padding: 5px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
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
            color: #9f1239;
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
        .section-gap { margin-top: 8px; }
        @media print {
            .no-print { display: none !important; }
            .sheet { border: 1px solid #000; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button type="button" onclick="window.print()">Print A4 Credit Note</button>
        <div class="mono">{{ $creditNote->credit_note_no }}</div>
    </div>

    @php
        $orig = $creditNote->originalInvoice;
        $posCode = $orig?->place_of_supply_code ?? $settings->state_code;
        $isIntraState = $posCode === $settings->state_code;
    @endphp

    <div class="sheet">
        <!-- Title & Shop Header -->
        <div class="header-title">GST CREDIT NOTE (SALES RETURN)</div>
        <div class="shop-name">{{ $settings->shop_name }}</div>
        <div class="shop-meta">
            {{ $settings->address }}<br>
            Ph: {{ $settings->phone }} |
            <strong>GSTIN:</strong> <span class="mono">{{ $settings->gstin ?: 'N/A' }}</span> |
            <strong>State:</strong> {{ $settings->state_name }} ({{ $settings->state_code }})
        </div>

        <!-- Buyer & Credit Note Meta -->
        <table>
            <tr>
                <td style="width: 55%;">
                    <div class="bold" style="margin-bottom: 2px; font-size: 10px; color: #444;">ISSUED TO (BUYER)</div>
                    <div class="bold" style="font-size: 12px;">
                        {{ $creditNote->customer?->name ?? $orig?->customer_name ?? 'Walk-in Customer' }}
                    </div>
                    @if($creditNote->customer?->address)
                        <div>{{ $creditNote->customer->address }}</div>
                    @endif
                    @if($creditNote->customer?->phone)
                        <div>Ph: <span class="mono">{{ $creditNote->customer->phone }}</span></div>
                    @endif
                    <div style="margin-top: 2px;">
                        <span class="bold">GSTIN:</span>
                        <span class="mono">{{ $creditNote->customer?->gstin ?? $orig?->customer_gstin ?? 'Unregistered (B2C)' }}</span>
                    </div>
                    <div>
                        <span class="bold">Place of Supply:</span> {{ $posCode }}
                    </div>
                </td>
                <td style="width: 45%;">
                    <table class="no-border" style="font-size: 10.5px;">
                        <tr>
                            <td class="bold" style="width: 48%;">Credit Note No:</td>
                            <td class="mono bold">{{ $creditNote->credit_note_no }}</td>
                        </tr>
                        <tr>
                            <td class="bold">Credit Note Date:</td>
                            <td class="mono">{{ $creditNote->return_date->format('d-m-Y') }}</td>
                        </tr>
                        <tr>
                            <td class="bold">Original Invoice No:</td>
                            <td class="mono bold">{{ $orig?->invoice_no ?? '—' }}</td>
                        </tr>
                        <tr>
                            <td class="bold">Original Invoice Date:</td>
                            <td class="mono">{{ $orig?->invoice_date?->format('d-m-Y') ?? '—' }}</td>
                        </tr>
                        @if($creditNote->reason)
                            <tr>
                                <td class="bold">Reason:</td>
                                <td>{{ $creditNote->reason }}</td>
                            </tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>

        <!-- Returned Line Items -->
        <table class="section-gap">
            <thead>
                <tr>
                    <th style="width: 4%;">#</th>
                    <th style="width: 30%;">Item Description</th>
                    <th style="width: 8%;">HSN</th>
                    <th style="width: 8%;" class="text-right">Ret. Qty</th>
                    <th style="width: 7%;">Unit</th>
                    <th style="width: 9%;" class="text-right">Rate</th>
                    <th style="width: 9%;" class="text-right">Taxable</th>
                    <th style="width: 5%;" class="text-right">GST%</th>
                    @if($isIntraState)
                        <th style="width: 5%;" class="text-right">CGST</th>
                        <th style="width: 5%;" class="text-right">SGST</th>
                    @else
                        <th style="width: 10%;" class="text-right">IGST</th>
                    @endif
                    <th style="width: 10%;" class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($creditNote->items as $i => $item)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td>{{ $item->product_name ?? $item->product?->name ?? 'Item' }}</td>
                        <td class="mono text-center">{{ $item->hsn_code ?? $item->product?->hsn_code ?? '—' }}</td>
                        <td class="mono text-right">{{ rtrim(rtrim(number_format((float) $item->quantity_returned, 3, '.', ''), '0'), '.') }}</td>
                        <td>{{ $item->unit_used }}</td>
                        <td class="mono text-right">{{ number_format($item->unit_price, 2) }}</td>
                        <td class="mono text-right">{{ number_format($item->taxable_value, 2) }}</td>
                        <td class="mono text-right">{{ number_format($item->gst_rate, 0) }}%</td>
                        @if($isIntraState)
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

        <!-- Amount in Words & Tax Reversal Totals -->
        <table class="section-gap">
            <tr>
                <td style="width: 58%;">
                    <div class="bold" style="font-size: 9.5px; color: #444;">TOTAL CREDIT VALUE IN WORDS</div>
                    <div class="bold" style="margin: 3px 0 8px 0;">
                        {{ $amountInWords }}
                    </div>
                    <div style="font-size: 9.5px; color: #555; border-top: 1px dashed #666; padding-top: 6px;">
                        This Credit Note reverses the proportional taxable value and GST output tax charged on Original Invoice
                        <strong class="mono">{{ $orig?->invoice_no ?? '—' }}</strong>.
                        Customer Khata balance has been credited accordingly.
                    </div>
                </td>
                <td style="width: 42%; padding: 4px 6px;">
                    <table class="no-border" style="font-size: 10.5px;">
                        <tr>
                            <td>Reversed Taxable Value</td>
                            <td class="mono text-right">₹{{ number_format($creditNote->taxable_total, 2) }}</td>
                        </tr>
                        @if($isIntraState)
                            <tr>
                                <td>Reversed CGST</td>
                                <td class="mono text-right">₹{{ number_format($creditNote->cgst_total, 2) }}</td>
                            </tr>
                            <tr>
                                <td>Reversed SGST</td>
                                <td class="mono text-right">₹{{ number_format($creditNote->sgst_total, 2) }}</td>
                            </tr>
                        @else
                            <tr>
                                <td>Reversed IGST</td>
                                <td class="mono text-right">₹{{ number_format($creditNote->igst_total, 2) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td>Round Off</td>
                            <td class="mono text-right">₹{{ number_format($creditNote->round_off, 2) }}</td>
                        </tr>
                        <tr style="border-top: 1px solid #222;">
                            <td class="bold" style="font-size: 12px; padding-top: 5px;">TOTAL CREDIT</td>
                            <td class="mono bold text-right" style="font-size: 12.5px; padding-top: 5px;">
                                ₹{{ number_format($creditNote->grand_total, 2) }}
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Signatures -->
        <table class="no-border section-gap" style="font-size: 9.5px;">
            <tr>
                <td style="width: 50%; vertical-align: bottom; padding-top: 32px;">
                    <div style="border-top: 1px solid #333; display: inline-block; padding-top: 2px;">
                        Receiver's / Customer's Signature
                    </div>
                </td>
                <td style="width: 50%; text-align: right; padding-top: 32px;">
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