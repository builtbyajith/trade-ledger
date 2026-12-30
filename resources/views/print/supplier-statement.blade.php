<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Supplier Statement — {{ $supplier->name }}</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
        .no-print { margin-bottom: 10px; padding: 8px 12px; background: #f1f5f9; border: 1px solid #cbd5e1; display: flex; justify-content: space-between; align-items: center; }
        .no-print button { background: #0f172a; color: #fff; border: none; padding: 5px 12px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .sheet { width: 100%; border: 1px solid #222; padding: 12px; }
        .title { text-align: center; font-size: 13px; font-weight: bold; text-decoration: underline; margin-bottom: 4px; }
        .shop { text-align: center; font-size: 18px; font-weight: bold; }
        .meta { text-align: center; font-size: 10.5px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #333; padding: 5px 6px; }
        th { background: #f3f4f6; font-size: 9.5px; text-transform: uppercase; }
        .mono { font-family: "Courier New", Courier, monospace; }
        .right { text-align: right; }
        .center { text-align: center; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">Print A4 Supplier Statement</button>
        <span class="mono">Generated: {{ now()->format('d-m-Y h:i A') }}</span>
    </div>

    <div class="sheet">
        <div class="title">SUPPLIER PAYABLE STATEMENT</div>
        <div class="shop">{{ $settings->shop_name }}</div>
        <div class="meta">{{ $settings->address }} · Ph: {{ $settings->phone }} @if($settings->gstin) · GSTIN: <span class="mono">{{ $settings->gstin }}</span> @endif</div>

        <table>
            <tr>
                <td style="width: 60%;">
                    <strong>{{ $supplier->name }}</strong><br>
                    GSTIN: <span class="mono">{{ $supplier->gstin ?: 'Unregistered' }}</span> ({{ $supplier->state_code }})<br>
                    @if($supplier->phone) Ph: <span class="mono">{{ $supplier->phone }}</span><br> @endif
                    @if($supplier->address) {{ $supplier->address }} @endif
                </td>
                <td style="width: 40%;">
                    <strong>Statement Date:</strong> <span class="mono">{{ now()->format('d-m-Y') }}</span><br>
                    <strong>Total Billed (Cr):</strong> <span class="mono">₹{{ number_format($statement['total_credit'], 2) }}</span><br>
                    <strong>Total Paid / Return (Dr):</strong> <span class="mono">₹{{ number_format($statement['total_debit'], 2) }}</span><br>
                    <strong>Closing Payable:</strong>
                    <span class="mono"><strong>₹{{ number_format(abs($statement['closing_balance']), 2) }} {{ $statement['closing_balance'] > 0 ? 'Cr' : ($statement['closing_balance'] < 0 ? 'Dr' : '') }}</strong></span>
                </td>
            </tr>
        </table>

        <table>
            <thead>
                <tr>
                    <th style="width: 12%;">Date</th>
                    <th style="width: 18%;">Reference</th>
                    <th style="width: 30%;">Particulars</th>
                    <th style="width: 13%;" class="right">Paid / Ret (Dr)</th>
                    <th style="width: 13%;" class="right">Billed (Cr)</th>
                    <th style="width: 14%;" class="right">Balance</th>
                </tr>
            </thead>
            <tbody>
                @forelse($statement['rows'] as $row)
                    <tr>
                        <td class="mono center">{{ $row['date']->format('d-m-Y') }}</td>
                        <td class="mono">{{ $row['reference'] }}</td>
                        <td>{{ $row['description'] }}</td>
                        <td class="mono right">{{ $row['debit'] > 0 ? number_format($row['debit'], 2) : '—' }}</td>
                        <td class="mono right">{{ $row['credit'] > 0 ? number_format($row['credit'], 2) : '—' }}</td>
                        <td class="mono right"><strong>{{ number_format(abs($row['running_balance']), 2) }} {{ $row['running_balance'] > 0 ? 'Cr' : ($row['running_balance'] < 0 ? 'Dr' : '') }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="center">No transactions recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>