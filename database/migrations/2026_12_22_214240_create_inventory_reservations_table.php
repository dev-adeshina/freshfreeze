<?php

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
        Schema::create('inventory_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_location_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_variation_id')->constrained()->restrictOnDelete();
            $table->string('checkout_key', 120)->nullable();
            $table->decimal('quantity', 10, 2);
            $table->string('status', 30)->default('active');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['checkout_key', 'product_variation_id'], 'inv_res_checkout_variation_unique');
            $table->index(['product_variation_id', 'status', 'expires_at'], 'inv_res_variation_status_expiry');
            $table->index(['status', 'expires_at'], 'inv_res_status_expiry');
            $table->index(['reference_type', 'reference_id'], 'inv_res_reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_reservations');
    }
};
