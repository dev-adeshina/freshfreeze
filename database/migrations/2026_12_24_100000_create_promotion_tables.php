<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotional_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('publish_starts_at')->nullable();
            $table->timestamp('publish_ends_at')->nullable();
            $table->string('discount_type', 20)->default('percentage');
            $table->decimal('discount_value', 10, 2)->default('0.00');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'publish_starts_at', 'publish_ends_at'], 'promotional_packages_publication');
        });

        Schema::create('promotional_package_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('promotional_package_id')->constrained('promotional_packages')->cascadeOnDelete();
            $table->foreignId('product_variation_id')->constrained('product_variations')->restrictOnDelete();
            $table->decimal('quantity', 10, 2);
            $table->timestamps();

            $table->unique(['promotional_package_id', 'product_variation_id'], 'promotional_package_items_unique');
        });

        Schema::create('cart_package_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
            $table->foreignId('promotional_package_id')->constrained('promotional_packages')->restrictOnDelete();
            $table->unsignedInteger('package_quantity');
            $table->timestamps();

            $table->unique(['cart_id', 'promotional_package_id'], 'cart_package_items_unique');
        });

        Schema::create('order_packages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('promotional_package_id')->nullable()->constrained('promotional_packages')->nullOnDelete();
            $table->string('package_name', 120);
            $table->string('package_slug', 140);
            $table->unsignedInteger('package_quantity');
            $table->unsignedBigInteger('regular_unit_price_kobo');
            $table->unsignedBigInteger('discount_per_unit_kobo');
            $table->unsignedBigInteger('unit_price_kobo');
            $table->unsignedBigInteger('discount_kobo');
            $table->unsignedBigInteger('line_total_kobo');
            $table->json('contents_snapshot');
            $table->string('currency', 3)->default('NGN');
            $table->timestamps();

            $table->index(['order_id', 'id'], 'order_packages_order_sequence');
        });

        Schema::create('quotation_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 30);
            $table->string('customer_email', 120)->nullable();
            $table->string('subject', 150);
            $table->text('request_details');
            $table->string('status', 20)->default('pending');
            $table->text('review_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'created_at'], 'quotation_requests_customer_recent');
            $table->index(['status', 'created_at'], 'quotation_requests_status_recent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_requests');
        Schema::dropIfExists('order_packages');
        Schema::dropIfExists('cart_package_items');
        Schema::dropIfExists('promotional_package_items');
        Schema::dropIfExists('promotional_packages');
    }
};
