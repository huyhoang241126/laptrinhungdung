<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bảng settings lưu cấu hình vận hành (thời gian pha chế TB, thời gian hết hạn đơn unpaid, ngưỡng hạng...)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('group', 50)->default('general');
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('settings')->insert([
            [
                'key' => 'avg_prep_minutes_per_order',
                'value' => '4',
                'group' => 'operations',
                'description' => 'Thời gian pha chế trung bình mỗi đơn hàng (phút)',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'unpaid_order_expire_minutes',
                'value' => '10',
                'group' => 'operations',
                'description' => 'Thời gian tự động hủy đơn chưa thanh toán (phút)',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        // 2. Nâng cấp bảng orders: table_id nullable (cho takeaway), order_type, queue_number, payment_method, expires_at, estimated_ready_at, payment_status refunded
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['table_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('table_id')->nullable()->change();
            $table->foreign('table_id')
                ->references('id')
                ->on('dining_tables')
                ->restrictOnDelete();

            $table->enum('order_type', ['dine_in', 'takeaway'])
                ->default('dine_in')
                ->after('order_code');

            $table->unsignedInteger('queue_number')
                ->nullable()
                ->after('order_type');

            $table->string('payment_method', 30)
                ->default('vietqr')
                ->after('payment_status');

            $table->timestamp('expires_at')
                ->nullable()
                ->after('order_date');

            $table->timestamp('estimated_ready_at')
                ->nullable()
                ->after('expires_at');

            $table->index(['order_date', 'queue_number'], 'idx_orders_date_queue');
            $table->index(['status', 'payment_status', 'expires_at'], 'idx_orders_expire_lookup');
        });

        DB::statement("ALTER TABLE `orders` MODIFY COLUMN `payment_status` ENUM('unpaid','pending_verification','paid','refunded') NOT NULL DEFAULT 'unpaid'");

        // Đồng bộ dữ liệu cũ nếu có
        DB::statement('
            UPDATE `orders` o
            INNER JOIN `payments` p ON p.order_id = o.id
            SET o.payment_method = p.payment_method
        ');

        // 3. Bảng refunds ghi nhận hoàn tiền khi hủy đơn ĐÃ thanh toán (1 đơn tối đa 1 bản ghi hoàn tiền)
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->unsignedInteger('amount');
            $table->unsignedInteger('points_clawed_back')->default(0);
            $table->unsignedInteger('points_shortfall')->default(0);
            $table->string('reason', 255);
            $table->foreignId('refunded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');

        DB::table('orders')
            ->where('payment_status', 'refunded')
            ->update(['payment_status' => 'paid']);

        DB::statement("ALTER TABLE `orders` MODIFY COLUMN `payment_status` ENUM('unpaid','pending_verification','paid') NOT NULL DEFAULT 'unpaid'");

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_date_queue');
            $table->dropIndex('idx_orders_expire_lookup');
            $table->dropColumn([
                'order_type',
                'queue_number',
                'payment_method',
                'expires_at',
                'estimated_ready_at',
            ]);
        });

        $firstTableId = DB::table('dining_tables')->orderBy('id')->value('id');
        if ($firstTableId) {
            DB::table('orders')->whereNull('table_id')->update(['table_id' => $firstTableId]);
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['table_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('table_id')->nullable(false)->change();
            $table->foreign('table_id')
                ->references('id')
                ->on('dining_tables')
                ->restrictOnDelete();
        });

        Schema::dropIfExists('settings');
    }
};

