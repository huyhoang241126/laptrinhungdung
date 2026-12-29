<?php

return [
    // Giá trị quy đổi 1 điểm tích lũy sang tiền mặt (1 điểm = 1.000 VND)
    'point_value' => (int) env('CAFE_POINT_VALUE', 1000),

    // Số tiền thanh toán thực tế để tích lũy được 1 điểm mới (10.000 VND = 1 điểm)
    'points_per_amount' => (int) env('CAFE_POINTS_PER_AMOUNT', 10000),

    // Tỷ lệ phần trăm giảm giá tối đa trên tổng tiền hóa đơn khi dùng điểm (tối đa 50%)
    'max_redeem_percent' => (int) env('CAFE_MAX_REDEEM_PERCENT', 50),

    // Bật/tắt hiển thị tài khoản demo sẵn trên trang đăng nhập Web Admin (ẩn khi deploy thật)
    'show_demo_login' => filter_var(env('CAFE_SHOW_DEMO_LOGIN', false), FILTER_VALIDATE_BOOLEAN),

    // Bật/tắt cho phép chọn/nhập số bàn thủ công qua API verify-qr (chỉ dùng khi demo/máy ảo; mặc định false)
    'allow_manual_table' => filter_var(env('ALLOW_MANUAL_TABLE', false), FILTER_VALIDATE_BOOLEAN),
];

