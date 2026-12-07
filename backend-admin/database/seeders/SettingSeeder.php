<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::setValue('avg_prep_minutes_per_order', '4', 'operations', 'Thời gian pha chế trung bình mỗi đơn hàng (phút)');
        Setting::setValue('unpaid_order_expire_minutes', '10', 'operations', 'Thời gian tự động hủy đơn VietQR chưa thanh toán (phút)');
        Setting::setValue('cash_order_expire_minutes', '60', 'operations', 'Thời gian tự động hủy đơn chờ thu tiền mặt tại quầy (phút)');

        Setting::setValue('tier_bronze_min_points', '0', 'loyalty', 'Điểm tích lũy trọn đời tối thiểu đạt hạng Đồng');
        Setting::setValue('tier_silver_min_points', '100', 'loyalty', 'Điểm tích lũy trọn đời tối thiểu đạt hạng Bạc');
        Setting::setValue('tier_gold_min_points', '300', 'loyalty', 'Điểm tích lũy trọn đời tối thiểu đạt hạng Vàng');

        Setting::setValue('tier_bronze_multiplier', '1.0', 'loyalty', 'Hệ số nhân điểm tích lũy hạng Đồng');
        Setting::setValue('tier_silver_multiplier', '1.2', 'loyalty', 'Hệ số nhân điểm tích lũy hạng Bạc');
        Setting::setValue('tier_gold_multiplier', '1.5', 'loyalty', 'Hệ số nhân điểm tích lũy hạng Vàng');

        Setting::setValue('birthday_voucher_code', 'FREE_CFSD', 'loyalty', 'Mã voucher tự động tặng vào ví khách hàng dịp sinh nhật');
        Setting::setValue('birthday_voucher_valid_days', '14', 'loyalty', 'Số ngày hiệu lực của voucher tặng sinh nhật');
    }
}
