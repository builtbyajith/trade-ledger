<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Khata Statement - {{ $customer->name }}</title>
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
            background: #0f172a;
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
            padding: 12px;
        }
        .header-title {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-decoration: underline;
            margin-bottom: 4px;
        }
        .shop-name {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
        }
        .shop-meta {
            text-align: center;
            font-size: 10.5px;
            margin-bottom: 10px;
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
        .summary-grid td {
            width: 33.33%;
            padding: 6px 8px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: "Courier New", Courier, monospace; }
        .bold { font-weight: bold; }
        .section-gap { margin-top: 8px; }
        .debit { color: #b91c1c; }
        .credit { color: #047857; }
        @media print {
            .no-print { display: none !important; }
            .sheet { border: 1px solid #000; }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button type="button" onclick="window.print()">Print A4 Statement</button>
        <div class="mono">Generated: {{ now()->format('d-m-Y h:i A') }}</div>
    </div>

    <div class="sheet">
        <div class="header-title">CUSTOMER ACCOUNT STATEMENT (KHATA)</div>
        <div class="shop-name">{{ $settings->shop_name }}</div>
        <div class="shop-meta">
            {{ $settings->address }}<br>
            Ph: {{ $settings->phone }}
            @if($settings->gstin)
                | <strong>GSTIN:</strong> <span class="mono">{{ $settings->gstin }}</span>
            @endif
        </div>

        <!-- Customer Details -->
        <table>
            <tr>
                <td style="width: 60%;">
                    <div class="bold" style="font-size: 10px; color: #444; margin-bottom: 2px;">CUSTOMER</div>
                    <div class="bold" style="font-size: 12px;">{{ $customer->name }}</div>
                    @if($customer->address)
                        <div>{{ $customer->address }}</div>
                    @endif
                    @if($customer->phone)
                        <div>Ph: <span class="mono">{{ $customer->phone }}</span></div>
                    @endif
                    @if($customer->gstin)
                        <div>GSTIN: <span class="mono">{{ $customer->gstin }}</span></div>
                    @endif
                </td>
                <td style="width: 40%;">
                    <div><strong>Statement Date:</strong> <span class="mono">{{ now()->format('d-m-Y') }}</span></div>
                    <div><strong>Total Billed (Dr):</strong> <span class="mono">₹{{ number_format($statement['total_debit'], 2) }}</span></div>
                    <div><strong>Total Received (Cr):</strong> <span class="mono">₹{{ number_format($statement['total_credit'], 2) }}</span></div>
                    <div style="margin-top: 4px; font-size: 12px;">
                        <strong>Closing Balance:</strong>
                        <span class="mono bold {{ $statement['closing_balance'] > 0 ? 'debit' : 'credit' }}">
                            ₹{{ number_format(abs($statement['closing_balance']), 2) }}
                            {{ $statement['closing_balance'] > 0 ? 'Dr' : ($statement['closing_balance'] < 0 ? 'Cr' : '') }}
                        </span>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Ledger Table -->
        <table class="section-gap">
            <thead>
                <tr>
                    <th style="width: 11%;">Date</th>
                    <th style="width: 18%;">Reference</th>
                    <th style="width: 31%;">Particulars</th>
                    <th style="width: 13%;" class="text-right">Debit (₹)</th>
                    <th style="width: 13%;" class="text-right">Credit (₹)</th>
                    <th style="width: 14%;" class="text-right">Balance (₹)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($statement['rows'] as $row)
                    <tr>
                        <td class="mono text-center">{{ $row['date']->format('d-m-Y') }}</td>
                        <td class="mono">{{ $row['reference'] }}</td>
                        <td>{{ $row['description'] }}</td>
                        <td class="mono text-right {{ $row['debit'] > 0 ? 'debit' : '' }}">
                            {{ $row['debit'] > 0 ? number_format($row['debit'], 2) : '—' }}
                        </td>
                        <td class="mono text-right {{ $row['credit'] > 0 ? 'credit' : '' }}">
                            {{ $row['credit'] > 0 ? number_format($row['credit'], 2) : '—' }}
                        </td>
                        <td class="mono text-right bold">
                            {{ number_format(abs($row['running_balance']), 2) }}
                            {{ $row['running_balance'] > 0 ? 'Dr' : ($row['running_balance'] < 0 ? 'Cr' : '') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center" style="padding: 16px; color: #666;">
                            No transactions recorded yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background: #f3f4f6;">
                    <th colspan="3" class="text-right">Totals</th>
                    <th class="mono text-right">₹{{ number_format($statement['total_debit'], 2) }}</th>
                    <th class="mono text-right">₹{{ number_format($statement['total_credit'], 2) }}</th>
                    <th class="mono text-right">
                        ₹{{ number_format(abs($statement['closing_balance']), 2) }}
                        {{ $statement['closing_balance'] > 0 ? 'Dr' : ($statement['closing_balance'] < 0 ? 'Cr' : '') }}
                    </th>
                </tr>
            </tfoot>
        </table>

        <!-- Footer -->
        <table class="section-gap" style="border: none;">
            <tr>
                <td style="border: none; width: 60%; padding-top: 28px; font-size: 9.5px; color: #555;">
                    @if($settings->upi_id)
                        <div><strong>UPI ID for Payment:</strong> <span class="mono">{{ $settings->upi_id }}</span></div>
                    @endif
                    <div style="margin-top: 4px;">This is a computer-generated account statement.</div>
                </td>
                <td style="border: none; width: 40%; text-align: right; padding-top: 28px;">
                    <div>For <strong>{{ $settings->shop_name }}</strong></div>
                    <div style="margin-top: 24px; border-top: 1px solid #333; display: inline-block; padding-top: 2px; font-size: 9.5px;">
                        Authorised Signatory
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>