<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_featured_products', function (Blueprint $table) {
            $table->foreignId('menu_product_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_featured_products');
    }
};
