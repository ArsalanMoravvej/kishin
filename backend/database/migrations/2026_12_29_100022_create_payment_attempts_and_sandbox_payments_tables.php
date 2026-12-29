<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->ulid('reference')->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->index('order_id');
            $table->string('gateway', 40);
            $table->string('gateway_reference')->nullable();
            $table->unsignedBigInteger('amount_toman');
            $table->string('status', 30);
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'gateway_reference']);
        });

        Schema::create('sandbox_gateway_payments', function (Blueprint $table) {
            $table->string('reference', 50)->primary();
            $table->ulid('merchant_reference')->unique();
            $table->unsignedBigInteger('amount_toman');
            $table->string('status', 30);
            $table->timestamp('expires_at');
            $table->timestamp('settled_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sandbox_gateway_payments');
        Schema::dropIfExists('payment_attempts');
    }
};
