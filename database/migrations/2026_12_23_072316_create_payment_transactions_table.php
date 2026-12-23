<?php

use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Pricing\Support\KoboMoney;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->string('provider', 30)->default(PaymentProvider::BankTransfer->value);
            $table->string('provider_reference', 100)->unique();
            $table->string('idempotency_key', 100)->nullable();
            $table->unsignedBigInteger('amount_kobo');
            $table->string('currency', 3)->default(KoboMoney::CURRENCY);
            $table->string('status', 30)->default(PaymentStatus::Pending->value);
            $table->string('customer_reference', 120)->nullable();
            $table->json('instructions')->nullable();
            $table->text('failure_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'idempotency_key'], 'payment_transactions_order_idempotency_unique');
            $table->index(['order_id', 'status'], 'payment_transactions_order_status');
            $table->index(['status', 'created_at'], 'payment_transactions_status_recent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
