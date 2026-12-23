<?php

namespace Database\Factories;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Inventory\Models\PreOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PreOrder>
 */
class PreOrderFactory extends Factory
{
    protected $model = PreOrder::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_variation_id' => ProductVariation::factory(),
            'customer_id' => null,
            'customer_name' => fake()->name(),
            'requested_quantity' => number_format(fake()->randomFloat(2, 1, 20), 2, '.', ''),
            'status' => PreOrderStatus::AwaitingPayment,
            'paid_at' => null,
            'released_at' => null,
            'released_by' => null,
        ];
    }

    public function paid(?\DateTimeInterface $paidAt = null): static
    {
        return $this->state(fn (): array => [
            'status' => PreOrderStatus::AwaitingStock,
            'paid_at' => $paidAt ?? now(),
        ]);
    }

    public function released(): static
    {
        return $this->state(fn (): array => [
            'status' => PreOrderStatus::Released,
            'paid_at' => now()->subHour(),
            'released_at' => now(),
        ]);
    }
}
