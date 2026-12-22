<?php

namespace Database\Factories;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Pricing\Models\ProductPrice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductPrice>
 */
class ProductPriceFactory extends Factory
{
    protected $model = ProductPrice::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_variation_id' => ProductVariation::factory(),
            'price_kobo' => fake()->numberBetween(10000, 500000),
            'effective_at' => now(),
            'updated_by' => User::factory()->staff(),
        ];
    }
}
