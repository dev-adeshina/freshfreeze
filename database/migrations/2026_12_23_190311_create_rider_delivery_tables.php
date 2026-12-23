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
        Schema::create('riders', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 32)->index();
            $table->text('operational_notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('delivery_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('rider_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 24)->index();
            $table->timestamp('estimated_delivery_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('on_the_way_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->boolean('is_current')->default(true);
            $table->timestamp('assigned_at');
            $table->timestamps();

            $table->index(['order_id', 'is_current'], 'delivery_assignments_order_current');
            $table->index(['rider_id', 'status', 'delivered_at'], 'delivery_assignments_rider_performance');
        });

        Schema::create('delivery_assignment_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_assignment_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('from_rider_id')->nullable()->constrained('riders')->restrictOnDelete();
            $table->foreignId('to_rider_id')->constrained('riders')->restrictOnDelete();
            $table->string('event', 24);
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);
            $table->timestamp('estimated_delivery_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at'], 'delivery_assignment_history_order');
            $table->index(['to_rider_id', 'to_status', 'created_at'], 'delivery_assignment_history_rider');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_assignment_histories');
        Schema::dropIfExists('delivery_assignments');
        Schema::dropIfExists('riders');
    }
};
