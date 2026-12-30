<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Barcode Labels — {{ $shopName }}</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 0;
            color: #000;
            background: #f8fafc;
        }
        .no-print {
            padding: 8px 14px;
            background: #0f172a;
            color: #fff;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .no-print button {
            background: #059669;
            color: #fff;
            border: none;
            padding: 6px 14px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
        }
        .no-print .meta {
            color: #cbd5e1;
            font-family: "Courier New", Courier, monospace;
        }
        .label-card {
            background: #fff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            text-align: center;
            overflow: hidden;
        }
        .shop-name {
            font-size: 7px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }
        .product-name {
            font-size: 7.5px;
            font-weight: bold;
            line-height: 1.1;
            max-height: 2.2em;
            overflow: hidden;
            width: 100%;
        }
        .barcode-wrap {
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 1px 0;
        }
        .barcode-wrap svg {
            max-width: 100%;
            height: auto;
            display: block;
        }
        .label-footer {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 7px;
            font-family: "Courier New", Courier, monospace;
            font-weight: bold;
            line-height: 1.1;
        }

        @if($format === 'thermal_50x25')
            @page {
                size: 50mm 25mm;
                margin: 0;
            }
            .sheet {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                padding: 10px;
            }
            .label-card {
                width: 50mm;
                height: 25mm;
                padding: 1.5mm 2mm;
                border: 1px dashed #cbd5e1;
                page-break-after: always;
                break-after: page;
            }
            .barcode-wrap svg {
                height: 9mm;
            }
        @elseif($format === 'thermal_38x25_2up')
            @page {
                size: 78mm 25mm;
                margin: 0;
            }
            .sheet {
                display: flex;
                flex-direction: column;
                gap: 6px;
                padding: 10px;
            }
            .row-2up {
                display: flex;
                width: 78mm;
                height: 25mm;
                justify-content: space-between;
                page-break-after: always;
                break-after: page;
            }
            .label-card {
                width: 38mm;
                height: 25mm;
                padding: 1.5mm 1.5mm;
                border: 1px dashed #cbd5e1;
            }
            .shop-name { font-size: 6px; }
            .product-name { font-size: 6.5px; }
            .label-footer { font-size: 6px; }
            .barcode-wrap svg {
                height: 8.5mm;
            }
        @else
            {{-- a4_sticker_sheet (4 columns) --}}
            @page {
                size: A4 portrait;
                margin: 8mm;
            }
            .sheet {
                width: 194mm;
                margin: 10px auto;
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 2mm;
                background: #fff;
                padding: 0;
            }
            .label-card {
                height: 25mm;
                padding: 1.5mm 2mm;
                border: 1px dashed #cbd5e1;
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .barcode-wrap svg {
                height: 9mm;
            }
        @endif

        @media print {
            body {
                background: #fff;
            }
            .no-print {
                display: none !important;
            }
            .sheet {
                margin: 0;
                padding: 0;
                gap: {{ $format === 'a4_sticker_sheet' ? '2mm' : '0' }};
            }
            .label-card {
                border: none;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <div>
            <button type="button" onclick="window.print()">Print {{ count($labels) }} Label(s)</button>
            <button type="button" onclick="window.close()" style="background:#475569; margin-left:6px;">Close</button>
        </div>
        <div class="meta">
            Format: {{ $format }} | Total: {{ count($labels) }}
        </div>
    </div>

    <div class="sheet">
        @if($format === 'thermal_38x25_2up')
            @foreach(array_chunk($labels, 2) as $pair)
                <div class="row-2up">
                    @foreach($pair as $label)
                        <div class="label-card">
                            <div class="shop-name">{{ $shopName }}</div>
                            <div class="product-name">{{ $label['name'] }}</div>
                            <div class="barcode-wrap">{!! $label['svg'] !!}</div>
                            <div class="label-footer">
                                <span>{{ $label['sku'] }}</span>
                                <span>₹{{ $label['mrp'] }}/{{ $label['unit'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        @else
            @foreach($labels as $label)
                <div class="label-card">
                    <div class="shop-name">{{ $shopName }}</div>
                    <div class="product-name">{{ $label['name'] }}</div>
                    <div class="barcode-wrap">{!! $label['svg'] !!}</div>
                    <div class="label-footer">
                        <span>{{ $label['sku'] }}</span>
                        <span>MRP ₹{{ $label['mrp'] }}</span>
                    </div>
                </div>
            @endforeach
        @endif
    </div>

</body>
</html>