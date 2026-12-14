<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('idempotency_key', 100);
            $table->string('endpoint', 100);
            $table->string('request_hash', 64);
            $table->unsignedSmallInteger('response_status')->default(201);
            $table->longText('response_body');
            $table->timestamp('expires_at')->index();
            $table->timestamps();

            $table->unique(['customer_id', 'idempotency_key'], 'customer_idempotency_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_idempotency_keys');
    }
};
