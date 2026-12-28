<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_products', function (Blueprint $table) {
            $table->enum('sale_type', ['fixed_price', 'percentage'])->nullable();
            $table->unsignedInteger('sale_amount')->nullable();
        });

        Schema::create('menu_product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('price_toman');
            $table->enum('sale_type', ['fixed_price', 'percentage'])->nullable();
            $table->unsignedInteger('sale_amount')->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index('menu_product_id');
        });

        Schema::create('menu_product_extras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('price_toman');
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index('menu_product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_product_extras');
        Schema::dropIfExists('menu_product_variants');

        Schema::table('menu_products', function (Blueprint $table) {
            $table->dropColumn(['sale_type', 'sale_amount']);
        });
    }
};
