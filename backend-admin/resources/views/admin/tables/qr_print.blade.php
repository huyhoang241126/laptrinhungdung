<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>In Thẻ QR Để Bàn - Coffee Shop</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: #F4EFEA;
            margin: 0;
            padding: 20px;
            color: #2C1E16;
        }
        .toolbar {
            text-align: center;
            margin-bottom: 20px;
        }
        .btn-print {
            background: #6F4E37;
            color: #fff;
            border: none;
            padding: 10px 24px;
            font-size: 15px;
            font-weight: 700;
            border-radius: 999px;
            cursor: pointer;
        }
        .cards-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 24px;
            justify-content: center;
        }
        .tent-card {
            width: 310px;
            background: #FFFFFF;
            border: 3px solid #4A3222;
            border-radius: 22px;
            padding: 22px 18px;
            text-align: center;
            page-break-inside: avoid;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
        }
        .brand {
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 1px;
            color: #8D5B4C;
            text-transform: uppercase;
        }
        .table-title {
            font-size: 30px;
            font-weight: 900;
            margin: 6px 0 14px;
            color: #2C1E16;
        }
        .qr-frame {
            display: inline-block;
            padding: 12px;
            border: 2px dashed #C87D55;
            border-radius: 16px;
            background: #fff;
        }
        .steps {
            margin-top: 16px;
            text-align: left;
            background: #FBF8F3;
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 13px;
            line-height: 1.55;
        }
        .token-hint {
            margin-top: 8px;
            font-family: monospace;
            font-size: 11px;
            color: #6B7280;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .tent-card { box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <button type="button" class="btn-print" onclick="window.print()">In Thẻ QR Để Bàn ({{ $tables->count() }} bàn)</button>
    </div>

    <div class="cards-grid">
        @foreach($tables as $t)
            <div class="tent-card">
                <div class="brand">COFFEE SHOP QR ORDER</div>
                <div class="table-title">BÀN SỐ {{ $t->table_number }}</div>
                <div class="qr-frame">
                    <div class="qr-print-node" data-payload="COFFEE_QR|{{ $t->qr_token }}"></div>
                </div>
                <div class="token-hint">Mã bàn: {{ $t->table_number }} ({{ $t->capacity }} chỗ)</div>
                <div class="steps">
                    <div><strong>1.</strong> Mở ứng dụng <strong>Coffee Shop</strong></div>
                    <div><strong>2.</strong> Bấm <strong>Quét mã QR tại bàn</strong></div>
                    <div><strong>3.</strong> Chọn món, đổi Voucher & Thanh toán <strong>VietQR</strong></div>
                </div>
            </div>
        @endforeach
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof QRCode === 'undefined') return;
            document.querySelectorAll('.qr-print-node').forEach(function (el) {
                new QRCode(el, {
                    text: el.getAttribute('data-payload'),
                    width: 185,
                    height: 185,
                    colorDark: '#1E140F',
                    colorLight: '#FFFFFF',
                    correctLevel: QRCode.CorrectLevel.H
                });
            });
        });
    </script>
</body>
</html>

