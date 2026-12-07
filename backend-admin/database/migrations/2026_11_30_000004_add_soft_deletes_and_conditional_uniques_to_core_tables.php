<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Thêm cột deleted_at cho 4 bảng: categories, products, customers, vouchers
        Schema::table('categories', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->softDeletes();
        });

        // 2. Chuyển sang Unique có điều kiện bằng cột ảo (Virtual Generated Column) active_key = IF(deleted_at IS NULL, 1, NULL):
        // - Khi bản ghi đang hoạt động (deleted_at IS NULL -> active_key = 1): CSDL chặn trùng tuyệt đối ở mức Index.
        // - Khi xóa mềm (deleted_at IS NOT NULL -> active_key = NULL): dữ liệu gốc (phone, name, code) giữ nguyên 100%,
        //   không chặn việc tạo/đăng ký lại bản ghi mới trùng tên/SĐT/mã, và cho phép nhiều bản xóa mềm cùng giá trị (vì NULL != NULL trong SQL Unique Index).
        DB::statement('ALTER TABLE `categories` DROP INDEX `categories_name_unique`');
        DB::statement('ALTER TABLE `categories` ADD COLUMN `active_key` TINYINT UNSIGNED GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) VIRTUAL');
        DB::statement('ALTER TABLE `categories` ADD UNIQUE INDEX `categories_name_active_unique` (`name`, `active_key`)');

        DB::statement('ALTER TABLE `products` ADD COLUMN `active_key` TINYINT UNSIGNED GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) VIRTUAL');
        DB::statement('ALTER TABLE `products` ADD UNIQUE INDEX `products_name_active_unique` (`name`, `active_key`)');

        DB::statement('ALTER TABLE `customers` DROP INDEX `customers_phone_unique`');
        DB::statement('ALTER TABLE `customers` ADD COLUMN `active_key` TINYINT UNSIGNED GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) VIRTUAL');
        DB::statement('ALTER TABLE `customers` ADD UNIQUE INDEX `customers_phone_active_unique` (`phone`, `active_key`)');

        DB::statement('ALTER TABLE `vouchers` DROP INDEX `vouchers_code_unique`');
        DB::statement('ALTER TABLE `vouchers` ADD COLUMN `active_key` TINYINT UNSIGNED GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, 1, NULL)) VIRTUAL');
        DB::statement('ALTER TABLE `vouchers` ADD UNIQUE INDEX `vouchers_code_active_unique` (`code`, `active_key`)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `vouchers` DROP INDEX `vouchers_code_active_unique`');
        DB::statement('ALTER TABLE `vouchers` DROP COLUMN `active_key`');
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->unique('code');
        });

        DB::statement('ALTER TABLE `customers` DROP INDEX `customers_phone_active_unique`');
        DB::statement('ALTER TABLE `customers` DROP COLUMN `active_key`');
        Schema::table('customers', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->unique('phone');
        });

        DB::statement('ALTER TABLE `products` DROP INDEX `products_name_active_unique`');
        DB::statement('ALTER TABLE `products` DROP COLUMN `active_key`');
        Schema::table('products', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        DB::statement('ALTER TABLE `categories` DROP INDEX `categories_name_active_unique`');
        DB::statement('ALTER TABLE `categories` DROP COLUMN `active_key`');
        Schema::table('categories', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->unique('name');
        });
    }
};

