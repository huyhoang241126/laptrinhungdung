<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Nâng cấp bảng customers: thêm birthday, birthday_voucher_year và lifetime_points
        Schema::table('customers', function (Blueprint $table) {
            $table->date('birthday')->nullable()->after('phone');
            $table->unsignedSmallInteger('birthday_voucher_year')->nullable()->after('birthday');
            $table->unsignedInteger('lifetime_points')->default(0)->after('points');
        });

        // 2. Bảng point_transactions: sổ cái duy nhất ghi nhận mọi biến động điểm tích lũy
        Schema::create('point_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->enum('type', ['earn', 'redeem', 'refund', 'admin_adjust', 'expire']);
            $table->integer('points'); // có dấu (+/-)
            $table->unsignedInteger('balance_after');
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 255);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['customer_id', 'created_at', 'id'], 'idx_pt_customer_created');
        });

        // 3. Nâng cấp bảng vouchers: thêm thời hạn, số ngày hiệu lực sau đổi, giới hạn tổng và giới hạn mỗi khách
        Schema::table('vouchers', function (Blueprint $table) {
            $table->timestamp('starts_at')->nullable()->after('min_order_amount');
            $table->timestamp('expires_at')->nullable()->after('starts_at');
            $table->unsignedSmallInteger('valid_days')->nullable()->after('expires_at');
            $table->unsignedInteger('usage_limit_total')->nullable()->after('valid_days');
            $table->unsignedInteger('per_customer_limit')->nullable()->after('usage_limit_total');
        });

        // 4. Nâng cấp bảng customer_vouchers: thêm expires_at và trạng thái expired
        Schema::table('customer_vouchers', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('redeemed_at');
        });

        DB::statement("ALTER TABLE `customer_vouchers` MODIFY COLUMN `status` ENUM('unused','used','expired') NOT NULL DEFAULT 'unused'");

        // 5. Bổ sung cấu hình ngưỡng hạng thành viên, hệ số nhân điểm, hạn đơn tiền mặt và voucher sinh nhật vào settings
        $now = now();
        $defaultSettings = [
            ['key' => 'cash_order_expire_minutes', 'value' => '60', 'group' => 'operations', 'description' => 'Thời gian tự động hủy đơn chờ thu tiền mặt tại quầy (phút)'],
            ['key' => 'tier_bronze_min_points', 'value' => '0', 'group' => 'loyalty', 'description' => 'Điểm tích lũy trọn đời tối thiểu đạt hạng Đồng'],
            ['key' => 'tier_silver_min_points', 'value' => '100', 'group' => 'loyalty', 'description' => 'Điểm tích lũy trọn đời tối thiểu đạt hạng Bạc'],
            ['key' => 'tier_gold_min_points', 'value' => '300', 'group' => 'loyalty', 'description' => 'Điểm tích lũy trọn đời tối thiểu đạt hạng Vàng'],
            ['key' => 'tier_bronze_multiplier', 'value' => '1.0', 'group' => 'loyalty', 'description' => 'Hệ số nhân điểm tích lũy hạng Đồng'],
            ['key' => 'tier_silver_multiplier', 'value' => '1.2', 'group' => 'loyalty', 'description' => 'Hệ số nhân điểm tích lũy hạng Bạc'],
            ['key' => 'tier_gold_multiplier', 'value' => '1.5', 'group' => 'loyalty', 'description' => 'Hệ số nhân điểm tích lũy hạng Vàng'],
            ['key' => 'birthday_voucher_code', 'value' => 'FREE_CFSD', 'group' => 'loyalty', 'description' => 'Mã voucher tự động tặng vào ví khách hàng dịp sinh nhật'],
            ['key' => 'birthday_voucher_valid_days', 'value' => '14', 'group' => 'loyalty', 'description' => 'Số ngày hiệu lực của voucher tặng sinh nhật'],
        ];

        foreach ($defaultSettings as $item) {
            DB::table('settings')->updateOrInsert(
                ['key' => $item['key']],
                [
                    'value' => $item['value'],
                    'group' => $item['group'],
                    'description' => $item['description'],
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        // 6. Backfill dữ liệu cũ cho point_transactions và lifetime_points (KHÔNG làm thay đổi customers.points hiện tại)
        $customers = DB::table('customers')->orderBy('id')->get();

        foreach ($customers as $c) {
            $currentPoints = max(0, (int) $c->points);

            $hasTx = DB::table('point_transactions')
                ->where('customer_id', $c->id)
                ->exists();

            if ($currentPoints > 0 && ! $hasTx) {
                DB::table('point_transactions')->insert([
                    'customer_id' => $c->id,
                    'type' => 'admin_adjust',
                    'points' => $currentPoints,
                    'balance_after' => $currentPoints,
                    'order_id' => null,
                    'voucher_id' => null,
                    'created_by' => null,
                    'note' => 'Số dư đầu kỳ (Backfill)',
                    'created_at' => $c->created_at ?? $now,
                ]);
            }

            // Suy tính lifetime_points = số dư hiện tại + tổng điểm đã đổi voucher + tổng điểm đã trừ trực tiếp trên đơn POS
            $redeemedVoucherPts = (int) DB::table('customer_vouchers')
                ->join('vouchers', 'vouchers.id', '=', 'customer_vouchers.voucher_id')
                ->where('customer_vouchers.customer_id', $c->id)
                ->sum('vouchers.points_required');

            $redeemedPosPts = (int) DB::table('orders')
                ->where('customer_id', $c->id)
                ->where('status', 'completed')
                ->sum('points_redeemed');

            $earnedOrderPts = (int) DB::table('orders')
                ->where('customer_id', $c->id)
                ->where('status', '!=', 'cancelled')
                ->where('payment_status', '!=', 'refunded')
                ->sum('points_earned');

            $lifetimePoints = max(
                $currentPoints + $redeemedVoucherPts + $redeemedPosPts,
                $earnedOrderPts
            );

            DB::table('customers')
                ->where('id', $c->id)
                ->update(['lifetime_points' => $lifetimePoints]);
        }
    }

    public function down(): void
    {
        DB::table('customer_vouchers')
            ->where('status', 'expired')
            ->update(['status' => 'unused']);

        DB::statement("ALTER TABLE `customer_vouchers` MODIFY COLUMN `status` ENUM('unused','used') NOT NULL DEFAULT 'unused'");

        Schema::table('customer_vouchers', function (Blueprint $table) {
            $table->dropColumn('expires_at');
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn([
                'starts_at',
                'expires_at',
                'valid_days',
                'usage_limit_total',
                'per_customer_limit',
            ]);
        });

        Schema::dropIfExists('point_transactions');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn([
                'birthday',
                'birthday_voucher_year',
                'lifetime_points',
            ]);
        });
    }
};

