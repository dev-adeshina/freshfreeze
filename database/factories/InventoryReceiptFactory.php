<?php

namespace Database\Factories;

use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Inventory\Models\InventoryReceipt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryReceipt>
 */
class InventoryReceiptFactory extends Factory
{
    protected $model = InventoryReceipt::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_location_id' => InventoryLocation::factory(),
            'reference' => 'RCPT-'.now()->format('Ymd').'-'.fake()->unique()->bothify('######'),
            'supplier_name' => fake()->company(),
            'received_at' => now(),
            'notes' => null,
            'received_by' => User::factory()->staff(),
        ];
    }
}
