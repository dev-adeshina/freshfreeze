<?php

use App\Domains\Inventory\Enums\PreOrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pre_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_variation_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name', 120);
            $table->decimal('requested_quantity', 10, 2);
            $table->string('status', 30)->default(PreOrderStatus::AwaitingPayment->value);
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'paid_at', 'id'], 'pre_orders_queue_order');
            $table->index(['product_variation_id', 'status', 'paid_at', 'id'], 'pre_orders_variation_fifo');
        });

        Schema::create('pre_order_release_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pre_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('requested_quantity', 10, 2);
            $table->decimal('usable_on_hand', 10, 2);
            $table->decimal('reserved_quantity', 10, 2);
            $table->decimal('available_quantity', 10, 2);
            $table->string('outcome', 30);
            $table->timestamps();

            $table->index(['pre_order_id', 'created_at'], 'pre_order_release_audits_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pre_order_release_audits');
        Schema::dropIfExists('pre_orders');
    }
};
