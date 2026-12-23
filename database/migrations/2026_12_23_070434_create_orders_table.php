<?php

use App\Domains\Order\Enums\OrderChannel;
use App\Domains\Order\Enums\OrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->string('channel', 20)->default(OrderChannel::Web->value);
            $table->string('status', 30)->default(OrderStatus::PendingPayment->value);

            $table->string('customer_name', 120);
            $table->string('customer_phone', 30);
            $table->string('customer_email', 120)->nullable();

            $table->foreignId('delivery_address_id')->nullable()->constrained('customer_addresses')->nullOnDelete();
            $table->string('delivery_zone', 60);
            $table->string('delivery_window', 40)->nullable();
            $table->string('delivery_street', 255);
            $table->string('delivery_city', 100);
            $table->string('delivery_state', 100);
            $table->string('delivery_landmark', 255)->nullable();
            $table->text('delivery_notes')->nullable();

            $table->unsignedBigInteger('subtotal_kobo');
            $table->unsignedBigInteger('discount_kobo')->default(0);
            $table->unsignedBigInteger('delivery_fee_kobo');
            $table->unsignedBigInteger('total_kobo');
            $table->string('currency', 3)->default('NGN');
            $table->boolean('is_pre_order')->default(false);

            $table->string('idempotency_key', 100)->nullable();
            $table->timestamps();

            $table->unique(['customer_id', 'idempotency_key'], 'orders_customer_idempotency_unique');
            $table->index(['customer_id', 'created_at'], 'orders_customer_recent');
            $table->index(['status', 'created_at'], 'orders_status_recent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
