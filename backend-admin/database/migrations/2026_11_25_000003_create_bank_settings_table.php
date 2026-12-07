<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_settings', function (Blueprint $table) {
            $table->id();
            $table->string('bank_id', 20);
            $table->string('bank_name', 100);
            $table->string('account_no', 50);
            $table->string('account_name', 100);
            $table->string('qr_template', 30)->default('compact2');
            $table->boolean('auto_approve_demo')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_settings');
    }
};

