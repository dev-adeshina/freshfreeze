<?php

namespace Database\Factories;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryReservationStatus;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Inventory\Models\InventoryReservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryReservation>
 */
class InventoryReservationFactory extends Factory
{
    protected $model = InventoryReservation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_location_id' => InventoryLocation::factory(),
            'product_variation_id' => ProductVariation::factory(),
            'checkout_key' => 'checkout-'.fake()->unique()->uuid(),
            'quantity' => number_format(fake()->randomFloat(2, 1, 20), 2, '.', ''),
            'status' => InventoryReservationStatus::Active,
            'expires_at' => null,
            'confirmed_at' => null,
            'released_at' => null,
            'expired_at' => null,
            'reference_type' => null,
            'reference_id' => null,
            'recorded_by' => User::factory()->staff(),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (): array => [
            'status' => InventoryReservationStatus::Confirmed,
            'confirmed_at' => now(),
        ]);
    }

    public function released(): static
    {
        return $this->state(fn (): array => [
            'status' => InventoryReservationStatus::Released,
            'released_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'status' => InventoryReservationStatus::Expired,
            'expired_at' => now(),
        ]);
    }
}
