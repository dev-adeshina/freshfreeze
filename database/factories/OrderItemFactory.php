<?php

namespace Database\Factories;

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'product_variation_id' => ProductVariation::factory(),
            'pre_order_id' => null,
            'product_name' => fake()->words(2, true),
            'variation_name' => fake()->word(),
            'sale_unit' => 'kg',
            'requested_quantity' => '1.00',
            'unit_price_kobo' => 650000,
            'discount_kobo' => 0,
            'line_total_kobo' => 650000,
            'is_pre_order' => false,
            'currency' => 'NGN',
        ];
    }
}
