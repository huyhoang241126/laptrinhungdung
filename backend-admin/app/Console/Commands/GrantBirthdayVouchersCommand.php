<?php

namespace App\Console\Commands;

use App\Services\LoyaltyService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GrantBirthdayVouchersCommand extends Command
{
    protected $signature = 'loyalty:grant-birthday-vouchers {--date= : Ngày kiểm tra định dạng YYYY-MM-DD (tùy chọn)}';

    protected $description = 'Tự động tặng voucher sinh nhật vào ví khách hàng có ngày sinh trùng hôm nay (tối đa mỗi năm 1 lần).';

    public function handle(LoyaltyService $loyaltyService): int
    {
        $rawDate = $this->option('date');
        $targetDate = $rawDate ? Carbon::parse((string) $rawDate) : now();

        $grantedCount = $loyaltyService->grantBirthdayVouchersForDate($targetDate);

        $this->info("Đã tặng voucher sinh nhật cho {$grantedCount} khách hàng (ngày {$targetDate->toDateString()}).");

        return self::SUCCESS;
    }
}

