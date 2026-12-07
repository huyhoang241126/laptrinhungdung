<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tem Dán Ly {{ $order->order_code }}</title>
    <style>
        @page {
            size: 50mm 30mm;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 0;
            color: #000;
            background: #f3f4f6;
        }
        .control-bar {
            text-align: center;
            padding: 10px;
            background: #2C1E16;
            color: #fff;
        }
        .btn-print {
            background: #E6A15C;
            color: #2C1E16;
            border: none;
            padding: 6px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }
        .labels-preview-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            padding: 12px;
        }
        .cup-label {
            width: 50mm;
            height: 30mm;
            background: #fff;
            padding: 2mm 2.5mm;
            border: 1px dashed #9ca3af;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            page-break-after: always;
            break-after: page;
        }
        .cup-label:last-child {
            page-break-after: auto;
            break-after: auto;
        }
        .top-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 8.5px;
            font-weight: bold;
            border-bottom: 1px solid #000;
            padding-bottom: 1mm;
        }
        .drink-name {
            font-size: 11px;
            font-weight: 800;
            line-height: 1.15;
            margin-top: 1mm;
        }
        .drink-options {
            font-size: 8.5px;
            line-height: 1.2;
            margin-top: 0.6mm;
        }
        .drink-note {
            font-size: 8px;
            font-style: italic;
            font-weight: bold;
            margin-top: 0.5mm;
        }
        .bottom-row {
            display: flex;
            justify-content: space-between;
            font-size: 7.5px;
            border-top: 0.5px dashed #555;
            padding-top: 0.6mm;
        }
        @media print {
            body {
                background: #fff;
            }
            .no-print {
                display: none !important;
            }
            .labels-preview-wrap {
                display: block;
                padding: 0;
            }
            .cup-label {
                border: none;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="no-print control-bar">
        <span style="margin-right: 12px;">Đơn <strong>{{ $order->order_code }}</strong> - Tổng cộng <strong>{{ count($cups) }}</strong> tem ly (Khổ 50x30mm)</span>
        <button type="button" class="btn-print" onclick="window.print()">In Tem Dán Ly Ngay (50x30mm)</button>
    </div>

    <div class="labels-preview-wrap">
        @forelse($cups as $cup)
            <div class="cup-label">
                <div>
                    <div class="top-row">
                        <span>#{{ str_pad((string) ($order->queue_number ?? $order->id), 2, '0', STR_PAD_LEFT) }} | {{ $order->order_type === 'takeaway' ? 'MANG ĐI' : 'BÀN ' . ($order->table?->table_number ?? '-') }}</span>
                        <span>Ly {{ $cup['cup_index'] }}/{{ $cup['total_cups'] }}</span>
                    </div>
                    <div class="drink-name">{{ $cup['product_name'] }}</div>
                    @if(!empty($cup['options_text']))
                        <div class="drink-options">{{ $cup['options_text'] }}</div>
                    @endif
                    @if(!empty($cup['note']))
                        <div class="drink-note">* {{ $cup['note'] }}</div>
                    @endif
                </div>
                <div class="bottom-row">
                    <span>{{ $order->order_code }}</span>
                    <span>{{ $order->order_date?->format('H:i d/m') }}</span>
                </div>
            </div>
        @empty
            <div class="no-print" style="padding: 24px;">Đơn hàng này không có ly nào để in tem.</div>
        @endforelse
    </div>

    @if(request()->boolean('autoprint') && count($cups) > 0)
        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    @endif
</body>
</html>

