<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->enum('type', ['fixed', 'percent', 'free_item']);
            $table->unsignedInteger('discount_value')->default(0);
            $table->unsignedInteger('max_discount')->nullable();
            $table->foreignId('free_product_id')
                ->nullable()
                ->constrained('products')
                ->nullOnDelete();
            $table->unsignedInteger('points_required');
            $table->unsignedInteger('min_order_amount')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};

