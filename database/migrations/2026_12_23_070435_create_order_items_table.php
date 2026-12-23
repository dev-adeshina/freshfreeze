<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('product_variation_id')->constrained('product_variations')->restrictOnDelete();
            $table->foreignId('pre_order_id')->nullable()->constrained('pre_orders')->nullOnDelete();

            $table->string('product_name', 150);
            $table->string('variation_name', 100);
            $table->string('sale_unit', 20);
            $table->decimal('requested_quantity', 10, 2);
            $table->unsignedBigInteger('unit_price_kobo');
            $table->unsignedBigInteger('discount_kobo')->default(0);
            $table->unsignedBigInteger('line_total_kobo');
            $table->boolean('is_pre_order')->default(false);
            $table->string('currency', 3)->default('NGN');
            $table->timestamps();

            $table->index(['order_id', 'id'], 'order_items_order_sequence');
            $table->index('pre_order_id', 'order_items_pre_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
