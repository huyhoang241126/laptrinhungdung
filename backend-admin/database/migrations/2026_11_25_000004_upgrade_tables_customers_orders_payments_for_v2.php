<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Nâng cấp bảng dining_tables: thêm qr_token unique
        Schema::table('dining_tables', function (Blueprint $table) {
            $table->string('qr_token', 64)->nullable()->after('status');
        });

        $existingTables = DB::table('dining_tables')->whereNull('qr_token')->get();
        foreach ($existingTables as $row) {
            DB::table('dining_tables')
                ->where('id', $row->id)
                ->update([
                    'qr_token' => sprintf('TBL%02d_%s', $row->table_number, bin2hex(random_bytes(12))),
                ]);
        }

        Schema::table('dining_tables', function (Blueprint $table) {
            $table->string('qr_token', 64)->nullable(false)->change();
            $table->unique('qr_token');
        });

        // 2. Nâng cấp bảng customers: thêm password (Bcrypt) và status ('active'|'locked')
        Schema::table('customers', function (Blueprint $table) {
            $table->string('password', 255)->nullable()->after('phone');
            $table->enum('status', ['active', 'locked'])->default('active')->after('points');
        });

        $defaultPasswordHash = Hash::make('123456');
        DB::table('customers')
            ->whereNull('password')
            ->update(['password' => $defaultPasswordHash]);

        Schema::table('customers', function (Blueprint $table) {
            $table->string('password', 255)->nullable(false)->change();
        });

        // 3. Nâng cấp bảng orders: user_id nullable, barista_id, customer_voucher_id, payment_status, preparation_status, transfer_content
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();

            $table->foreignId('barista_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('customer_voucher_id')
                ->nullable()
                ->after('customer_id')
                ->constrained('customer_vouchers')
                ->nullOnDelete();

            $table->enum('payment_status', ['unpaid', 'pending_verification', 'paid'])
                ->default('unpaid')
                ->after('status');

            $table->enum('preparation_status', ['waiting', 'preparing', 'served', 'cancelled'])
                ->default('waiting')
                ->after('payment_status');

            $table->string('transfer_content', 100)
                ->nullable()
                ->after('cancel_reason');
        });

        // 4. Nâng cấp bảng payments: user_id nullable và mở rộng enum payment_method
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });

        DB::statement("ALTER TABLE `payments` MODIFY COLUMN `payment_method` ENUM('cash','transfer','card','vietqr','voucher') NOT NULL DEFAULT 'cash'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `payments` MODIFY COLUMN `payment_method` ENUM('cash','transfer','card') NOT NULL DEFAULT 'cash'");

        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['customer_voucher_id']);
            $table->dropForeign(['barista_id']);
            $table->dropForeign(['user_id']);

            $table->dropColumn([
                'barista_id',
                'customer_voucher_id',
                'payment_status',
                'preparation_status',
                'transfer_content',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['password', 'status']);
        });

        Schema::table('dining_tables', function (Blueprint $table) {
            $table->dropUnique(['qr_token']);
            $table->dropColumn('qr_token');
        });
    }
};

