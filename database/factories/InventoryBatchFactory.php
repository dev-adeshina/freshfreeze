<?php

namespace Database\Factories;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Inventory\Models\InventoryReceipt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryBatch>
 */
class InventoryBatchFactory extends Factory
{
    protected $model = InventoryBatch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->randomFloat(2, 1, 100);

        return [
            'inventory_receipt_id' => InventoryReceipt::factory(),
            'inventory_location_id' => InventoryLocation::factory(),
            'product_variation_id' => ProductVariation::factory(),
            'batch_code' => 'BATCH-'.now()->format('Ymd').'-'.fake()->unique()->bothify('######'),
            'supplier_name' => fake()->company(),
            'received_at' => now(),
            'expires_at' => null,
            'processed_at' => null,
            'frozen_at' => null,
            'quantity_received' => number_format($quantity, 2, '.', ''),
            'on_hand_quantity' => number_format($quantity, 2, '.', ''),
            'status' => InventoryBatchStatus::Active,
            'notes' => null,
            'received_by' => User::factory()->staff(),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'expires_at' => now()->subDay()->toDateString(),
            'status' => InventoryBatchStatus::Expired,
        ]);
    }
}
