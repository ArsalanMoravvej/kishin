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
            $table->ulid('reference')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('idempotency_key');
            $table->string('request_fingerprint', 64);
            $table->string('status', 40);
            $table->string('fulfillment', 20);
            $table->string('contact_first_name');
            $table->string('contact_last_name');
            $table->string('contact_phone', 20);
            $table->unsignedBigInteger('subtotal_before_discounts_toman');
            $table->unsignedBigInteger('sale_discount_toman');
            $table->string('promo_code', 40)->nullable();
            $table->unsignedBigInteger('promo_discount_toman');
            $table->unsignedBigInteger('total_toman');
            $table->timestamps();

            $table->unique(['user_id', 'idempotency_key']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            $table->string('name');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->string('variant_name')->nullable();
            $table->unsignedSmallInteger('quantity');
            $table->json('extras');
            $table->unsignedBigInteger('unit_price_toman');
            $table->unsignedBigInteger('extras_price_toman');
            $table->unsignedBigInteger('sale_discount_toman');
            $table->unsignedBigInteger('total_price_toman');
            $table->timestamps();

            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
