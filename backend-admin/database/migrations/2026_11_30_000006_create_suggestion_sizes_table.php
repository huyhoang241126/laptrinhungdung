<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('suggestion_sizes')) {
            Schema::create('suggestion_sizes', function (Blueprint $table) {
                $table->id();
                $table->string('category_group', 50)->index();
                $table->json('category_tags')->nullable();
                $table->string('name', 100);
                $table->string('normalized_name', 120)->index();
                $table->unsignedInteger('default_extra_price')->default(0);
                $table->unsignedSmallInteger('size_rank')->default(1);
                $table->string('reason', 200);
                $table->unsignedInteger('popularity')->default(50);
                $table->timestamps();

                $table->unique(['category_group', 'normalized_name'], 'suggestion_sizes_group_name_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('suggestion_sizes');
    }
};

