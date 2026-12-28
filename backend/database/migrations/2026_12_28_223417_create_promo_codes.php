<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->enum('discount_type', ['percentage', 'fixed_amount']);
            $table->unsignedInteger('amount');
            $table->boolean('applies_to_all')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('redemption_limit')->nullable();
            $table->unsignedInteger('customer_limit')->nullable();
            $table->timestamps();
        });

        Schema::create('promo_code_categories', function (Blueprint $table) {
            $table->foreignId('promo_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_category_id')->constrained()->cascadeOnDelete();
            $table->index('menu_category_id');
            $table->primary(['promo_code_id', 'menu_category_id']);
        });

        Schema::create('promo_code_products', function (Blueprint $table) {
            $table->foreignId('promo_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_product_id')->constrained()->cascadeOnDelete();
            $table->index('menu_product_id');
            $table->primary(['promo_code_id', 'menu_product_id']);
        });

        Schema::create('promo_code_variants', function (Blueprint $table) {
            $table->foreignId('promo_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_product_variant_id')->constrained()->cascadeOnDelete();
            $table->index('menu_product_variant_id');
            $table->primary(['promo_code_id', 'menu_product_variant_id']);
        });

        Schema::create('promo_code_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promo_code_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->index('user_id');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['promo_code_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_code_redemptions');
        Schema::dropIfExists('promo_code_variants');
        Schema::dropIfExists('promo_code_products');
        Schema::dropIfExists('promo_code_categories');
        Schema::dropIfExists('promo_codes');
    }
};
