<?php

namespace Database\Factories;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Pricing\Models\ProductPriceHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductPriceHistory>
 */
class ProductPriceHistoryFactory extends Factory
{
    protected $model = ProductPriceHistory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $previous = fake()->numberBetween(10000, 300000);

        return [
            'product_variation_id' => ProductVariation::factory(),
            'previous_price_kobo' => $previous,
            'new_price_kobo' => $previous + fake()->numberBetween(1000, 50000),
            'effective_at' => now(),
            'actor_id' => User::factory()->staff(),
        ];
    }
}
