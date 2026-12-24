<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('base_product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('recommended_product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['base_product_id', 'recommended_product_id'])->name('prod_rec_unique');
            $table->index(['base_product_id', 'is_active', 'sort_order'])->name('prod_rec_base_active_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_recommendations');
    }
};
