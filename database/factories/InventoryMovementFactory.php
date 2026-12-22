<?php

namespace Database\Factories;

use App\Domains\Inventory\Enums\InventoryMovementType;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryMovement>
 */
class InventoryMovementFactory extends Factory
{
    protected $model = InventoryMovement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $batch = InventoryBatch::factory()->create();

        return [
            'inventory_batch_id' => $batch->id,
            'inventory_location_id' => $batch->inventory_location_id,
            'product_variation_id' => $batch->product_variation_id,
            'type' => InventoryMovementType::Received,
            'quantity' => $batch->quantity_received,
            'quantity_before' => '0.00',
            'quantity_after' => $batch->quantity_received,
            'reference_type' => InventoryBatch::class,
            'reference_id' => $batch->id,
            'notes' => null,
            'recorded_by' => User::factory()->staff(),
            'recorded_at' => now(),
        ];
    }
}
