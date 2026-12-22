<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Enums\InventoryMovementType;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Domains\Inventory\Support\InventoryQuantity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordInventoryAdjustment
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, InventoryBatch $batch, array $attributes): InventoryMovement
    {
        $type = InventoryMovementType::tryFrom((string) ($attributes['type'] ?? ''));

        if (! $type instanceof InventoryMovementType || ! $type->isManualAdjustment()) {
            throw ValidationException::withMessages(['type' => 'Select a valid adjustment type.']);
        }

        $quantity = InventoryQuantity::normalize($attributes['quantity'] ?? null, 'quantity');
        $notes = is_string($attributes['notes'] ?? null) && trim((string) $attributes['notes']) !== ''
            ? trim((string) $attributes['notes'])
            : null;

        return DB::transaction(function () use ($actor, $batch, $type, $quantity, $notes): InventoryMovement {
            ProductVariation::query()
                ->whereKey($batch->product_variation_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedBatch = InventoryBatch::query()
                ->whereKey($batch->id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = InventoryQuantity::normalize($lockedBatch->on_hand_quantity, 'on_hand_quantity', allowZero: true);
            $after = $type->direction() === 1
                ? bcadd($before, $quantity, 2)
                : bcsub($before, $quantity, 2);

            if (bccomp($after, '0.00', 2) < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'This adjustment would make the batch quantity negative.',
                ]);
            }

            $lockedBatch->forceFill([
                'on_hand_quantity' => $after,
                'status' => $this->resolveStatus($lockedBatch, $after, $type),
            ])->save();

            return InventoryMovement::query()->create([
                'inventory_batch_id' => $lockedBatch->id,
                'inventory_location_id' => $lockedBatch->inventory_location_id,
                'product_variation_id' => $lockedBatch->product_variation_id,
                'type' => $type,
                'quantity' => $quantity,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference_type' => InventoryBatch::class,
                'reference_id' => $lockedBatch->id,
                'notes' => $notes,
                'recorded_by' => $actor->id,
                'recorded_at' => now(),
            ]);
        });
    }

    private function resolveStatus(InventoryBatch $batch, string $after, InventoryMovementType $type): InventoryBatchStatus
    {
        if ($type === InventoryMovementType::Expired) {
            return InventoryBatchStatus::Expired;
        }

        if (InventoryQuantity::isZero($after)) {
            return InventoryBatchStatus::Depleted;
        }

        if ($batch->expires_at !== null && $batch->expires_at->isPast() && ! $batch->expires_at->isToday()) {
            return InventoryBatchStatus::Expired;
        }

        return InventoryBatchStatus::Active;
    }
}
