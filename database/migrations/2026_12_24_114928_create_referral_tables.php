<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->string('code', 32)->unique();
            $table->timestamps();
            $table->unique('customer_id');
        });

        Schema::create('referral_attributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referred_customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referrer_customer_id')->constrained('users')->cascadeOnDelete();
            $table->string('code', 32);
            $table->timestamp('attributed_at');
            $table->timestamps();
            $table->unique('referred_customer_id');
        });

        Schema::create('referral_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('qualifying_order_id')->constrained('orders')->cascadeOnDelete();
            $table->integer('amount_kobo')->default(100000);
            $table->string('status', 16)->default('issued');
            $table->timestamp('issued_at');
            $table->timestamp('redeemed_at')->nullable();
            $table->foreignId('redeemed_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamps();
            $table->unique('qualifying_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_rewards');
        Schema::dropIfExists('referral_attributions');
        Schema::dropIfExists('referral_codes');
    }
};
