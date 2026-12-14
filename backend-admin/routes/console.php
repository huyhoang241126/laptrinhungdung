<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Chạy tự động mỗi phút để hủy các đơn chưa thanh toán (unpaid) quá thời hạn expires_at
Schedule::command('orders:expire-unpaid')
    ->everyMinute()
    ->withoutOverlapping();

// Chạy hằng ngày lúc 07:00 sáng để tặng voucher sinh nhật vào ví khách hàng (mỗi năm tối đa 1 lần)
Schedule::command('loyalty:grant-birthday-vouchers')
    ->dailyAt('07:00')
    ->withoutOverlapping();

// Dọn các bản ghi Idempotency-Key đã hết hạn hằng ngày lúc 03:00 sáng
Schedule::command('idempotency:prune')
    ->dailyAt('03:00')
    ->withoutOverlapping();
