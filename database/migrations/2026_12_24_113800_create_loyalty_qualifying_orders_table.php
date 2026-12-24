<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_qualifying_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->timestamp('qualified_at');
            $table->timestamps();

            $table->unique('order_id');
            $table->index(['customer_id', 'qualified_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_qualifying_orders');
    }
};
