<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\PrepaidOrderService;
use Illuminate\Console\Command;

class ExpireUnpaidOrdersCommand extends Command
{
    protected $signature = 'orders:expire-unpaid';

    protected $description = 'Tự động hủy các đơn hàng chưa thanh toán (unpaid) đã quá thời hạn expires_at, hoàn voucher và giải phóng bàn.';

    public function handle(PrepaidOrderService $prepaidOrderService): int
    {
        $now = now();

        // Chỉ lấy ứng viên đang pending + unpaid và đã tới hạn expires_at;
        // bỏ qua ngay các đơn đã chuyển sang pending_verification hoặc paid.
        $candidateIds = Order::where('status', 'pending')
            ->where('payment_status', 'unpaid')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->orderBy('id')
            ->pluck('id');

        $expiredCount = 0;

        foreach ($candidateIds as $orderId) {
            if ($prepaidOrderService->expireSingleUnpaidOrder((int) $orderId, $now)) {
                $expiredCount++;
            }
        }

        $this->info("Đã kiểm tra và tự động hủy {$expiredCount} đơn quá hạn thanh toán.");

        return self::SUCCESS;
    }
}

