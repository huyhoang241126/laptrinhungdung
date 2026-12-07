<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'description')) {
            Schema::table('products', function (Blueprint $table) {
                $table->text('description')->nullable()->after('name');
            });
        }

        if (! Schema::hasTable('suggestion_dishes')) {
            Schema::create('suggestion_dishes', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150)->unique();
                $table->string('normalized_name', 180)->index();
                $table->string('category_name', 100)->index();
                $table->string('description', 500)->nullable();
                $table->unsignedInteger('price_min')->default(0);
                $table->unsignedInteger('price_max')->default(0);
                $table->unsignedInteger('suggested_price')->default(0);
                $table->json('default_sizes')->nullable();
                $table->json('default_toppings')->nullable();
                $table->string('source', 30)->default('template')->index();
                $table->unsignedInteger('popularity_score')->default(50);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('suggestion_toppings')) {
            Schema::create('suggestion_toppings', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('normalized_name', 120)->index();
                $table->json('category_tags')->nullable();
                $table->json('dish_keywords')->nullable();
                $table->unsignedInteger('suggested_price')->default(0);
                $table->unsignedInteger('popularity_score')->default(50);
                $table->string('source', 30)->default('template')->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('suggestion_toppings');
        Schema::dropIfExists('suggestion_dishes');

        if (Schema::hasColumn('products', 'description')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }
    }
};

