<?php

namespace Database\Factories;

use App\Domains\Inventory\Models\InventoryLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryLocation>
 */
class InventoryLocationFactory extends Factory
{
    protected $model = InventoryLocation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Ibadan Main Warehouse',
            'code' => 'IBADAN-'.fake()->unique()->numerify('###'),
            'city' => 'Ibadan',
            'is_active' => true,
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (): array => [
            'code' => 'IBADAN-MAIN',
            'is_default' => true,
        ]);
    }
}
