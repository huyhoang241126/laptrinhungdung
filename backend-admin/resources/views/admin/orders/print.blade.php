<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>In Hóa đơn {{ $order->order_code }}</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            width: 80mm;
            margin: 0 auto;
            padding: 4mm 3.5mm;
            color: #000;
            font-size: 12px;
            line-height: 1.38;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .fw-bold { font-weight: bold; }
        .shop-name {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .queue-banner {
            font-size: 20px;
            font-weight: bold;
            margin: 4px 0 2px;
        }
        .table-banner {
            font-size: 17px;
            font-weight: bold;
            border: 1.5px solid #000;
            padding: 3px 8px;
            display: inline-block;
            margin: 4px 0;
        }
        .divider {
            border-top: 1px dashed #000;
            margin: 7px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 3px 0;
            vertical-align: top;
        }
        .item-note {
            font-style: italic;
            font-size: 11px;
        }
        .item-option {
            font-size: 11px;
            padding-left: 6px;
        }
        .grand-total {
            font-size: 15px;
            font-weight: bold;
        }
        .payment-stamp {
            border: 1px solid #000;
            padding: 4px;
            font-weight: bold;
            margin-top: 6px;
            text-align: center;
        }
        .control-bar {
            text-align: center;
            padding: 8px 0 12px;
            border-bottom: 1px solid #ddd;
            margin-bottom: 10px;
        }
        .btn-print {
            background: #2C1E16;
            color: #fff;
            border: none;
            padding: 7px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                margin: 0;
                width: 80mm;
            }
        }
    </style>
</head>
<body>
    <div class="no-print control-bar">
        <button type="button" class="btn-print" onclick="window.print()">In hóa đơn ngay (80mm)</button>
    </div>

    <div class="text-center">
        <div class="shop-name">COFFEE SHOP QR POS</div>
        <div>ĐC: Khu Công Nghệ Cao - TP.HCM</div>
        <div>Hotline: 1900 6868</div>
        @if($order->queue_number)
            <div class="queue-banner">SỐ THỨ TỰ: #{{ str_pad((string) $order->queue_number, 2, '0', STR_PAD_LEFT) }}</div>
        @endif
        <div class="table-banner">
            @if(($order->order_type ?? 'dine_in') === 'takeaway')
                MANG ĐI (TAKEAWAY)
            @elseif($order->table?->table_number)
                BÀN SỐ {{ $order->table->table_number }}
            @else
                —
            @endif
        </div>
        <div class="fw-bold">PHIẾU THANH TOÁN & PHA CHẾ</div>
    </div>

    <div class="divider"></div>
    <div>Mã đơn: <strong>{{ $order->order_code }}</strong></div>
    <div>Ngày giờ: {{ $order->order_date?->format('H:i d/m/Y') }}</div>
    <div>Khách hàng: {{ $order->customer?->name ?? 'Khách lẻ' }}{{ $order->customer?->phone ? ' ('.$order->customer->phone.')' : '' }}</div>
    <div>Phục vụ/Pha chế: {{ $order->barista?->name ?? $order->user?->name ?? 'Hệ thống QR Order' }}</div>
    <div class="divider"></div>

    <table>
        <thead>
            <tr>
                <th style="text-align: left; width: 46%;">Tên món</th>
                <th class="text-center" style="width: 12%;">SL</th>
                <th class="text-right" style="width: 20%;">Đ.Giá</th>
                <th class="text-right" style="width: 22%;">T.Tiền</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>
                        <span class="fw-bold">{{ $item->product?->name }}</span>
                        @if($item->options && $item->options->isNotEmpty())
                            @foreach($item->options as $opt)
                                <div class="item-option">+ {{ $opt->option_name }}{{ $opt->extra_price > 0 ? ' (+'.number_format($opt->extra_price, 0, ',', '.').'đ)' : '' }}</div>
                            @endforeach
                        @endif
                        @if($item->note)
                            <div class="item-note">* Ghi chú: {{ $item->note }}</div>
                        @endif
                    </td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right">{{ number_format($item->price, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($item->amount, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="divider"></div>
    <table>
        <tr>
            <td>Tạm tính:</td>
            <td class="text-right">{{ number_format($order->total_amount, 0, ',', '.') }} đ</td>
        </tr>
        @if($order->discount_amount > 0 || $order->customerVoucher)
            <tr>
                <td>
                    Giảm giá
                    @if($order->customerVoucher?->voucher)
                        ({{ $order->customerVoucher->voucher->code }}):
                    @elseif($order->points_redeemed > 0)
                        ({{ $order->points_redeemed }} điểm):
                    @else
                        Voucher:
                    @endif
                </td>
                <td class="text-right">-{{ number_format($order->discount_amount, 0, ',', '.') }} đ</td>
            </tr>
        @endif
        <tr class="grand-total">
            <td>TỔNG THANH TOÁN:</td>
            <td class="text-right">{{ number_format($order->final_amount, 0, ',', '.') }} đ</td>
        </tr>
        @if($order->payment && $order->payment->payment_method === 'cash')
            <tr>
                <td>Tiền khách đưa:</td>
                <td class="text-right">{{ number_format($order->payment->amount_received, 0, ',', '.') }} đ</td>
            </tr>
            <tr>
                <td>Tiền thừa trả khách:</td>
                <td class="text-right">{{ number_format($order->payment->change_amount, 0, ',', '.') }} đ</td>
            </tr>
        @endif
        @if($order->points_earned > 0 && $order->payment_status !== 'refunded')
            <tr>
                <td>Điểm tích lũy nhận được:</td>
                <td class="text-right">+{{ $order->points_earned }} điểm</td>
            </tr>
        @endif
    </table>

    @php
        if ($order->payment_status === 'refunded') {
            $stampText = 'ĐÃ HOÀN TIỀN (' . number_format($order->refund?->amount ?? $order->final_amount, 0, ',', '.') . 'Đ)';
        } elseif ($order->payment_status === 'paid' || $order->status === 'completed') {
            if ($order->payment?->payment_method === 'voucher' || (int) $order->final_amount === 0) {
                $stampText = 'ĐỔI VOUCHER MIỄN PHÍ 0Đ';
            } elseif ($order->payment?->payment_method === 'vietqr') {
                $stampText = 'ĐÃ THANH TOÁN VIETQR';
            } elseif ($order->payment?->payment_method === 'cash') {
                $stampText = 'ĐÃ THANH TOÁN TIỀN MẶT';
            } else {
                $stampText = 'ĐÃ THANH TOÁN ('.strtoupper($order->payment?->payment_method ?? 'TIỀN MẶT').')';
            }
        } else {
            $stampText = 'CHỜ THANH TOÁN';
        }
    @endphp

    <div class="payment-stamp">{{ $stampText }}</div>

    <div class="divider"></div>
    <div class="text-center">
        <div>Chúc Quý khách ngon miệng!</div>
        <div>Hẹn gặp lại Quý khách lần sau.</div>
    </div>

    @if(request()->boolean('autoprint'))
        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    @endif
</body>
</html>
