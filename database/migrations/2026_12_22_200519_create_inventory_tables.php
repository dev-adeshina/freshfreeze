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
        Schema::create('inventory_locations', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 50)->unique();
            $table->string('city', 100)->default('Ibadan');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('inventory_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_location_id')->constrained()->restrictOnDelete();
            $table->string('reference', 80)->unique();
            $table->string('supplier_name', 150);
            $table->timestamp('received_at');
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['inventory_location_id', 'received_at']);
        });

        Schema::create('inventory_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_receipt_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('inventory_location_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_variation_id')->constrained()->restrictOnDelete();
            $table->string('batch_code', 80)->unique();
            $table->string('supplier_name', 150);
            $table->timestamp('received_at');
            $table->date('expires_at')->nullable();
            $table->date('processed_at')->nullable();
            $table->date('frozen_at')->nullable();
            $table->decimal('quantity_received', 10, 2);
            $table->decimal('on_hand_quantity', 10, 2);
            $table->string('status', 30)->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['product_variation_id', 'status']);
            $table->index(['inventory_location_id', 'received_at']);
            $table->index('expires_at');
        });

        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_location_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_variation_id')->constrained()->restrictOnDelete();
            $table->string('type', 40);
            $table->decimal('quantity', 10, 2);
            $table->decimal('quantity_before', 10, 2);
            $table->decimal('quantity_after', 10, 2);
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['inventory_batch_id', 'recorded_at']);
            $table->index(['product_variation_id', 'type']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_batches');
        Schema::dropIfExists('inventory_receipts');
        Schema::dropIfExists('inventory_locations');
    }
};
