<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 32)->unique();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('table_id')
                ->constrained('dining_tables')
                ->restrictOnDelete();
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->nullOnDelete();
            $table->dateTime('order_date');
            $table->enum('status', ['pending', 'completed', 'cancelled'])->default('pending');
            $table->unsignedInteger('total_amount')->default(0);
            $table->unsignedInteger('discount_amount')->default(0);
            // final_amount luôn >= 0 sau khi áp dụng giảm giá đổi điểm
            $table->unsignedInteger('final_amount')->default(0);
            $table->unsignedInteger('points_redeemed')->default(0);
            $table->unsignedInteger('points_earned')->default(0);
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

