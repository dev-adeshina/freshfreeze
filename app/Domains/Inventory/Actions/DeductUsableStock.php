<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Enums\InventoryMovementType;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Domains\Inventory\Support\InventoryQuantity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class DeductUsableStock
{
    /**
     * Deduct a full quantity from usable batches in deterministic batch-ID order,
     * appending an immutable movement for every affected batch.
     *
     * Callers must hold the product variation row lock inside a transaction.
     */
    public function handle(
        int $variationId,
        string $quantity,
        InventoryMovementType $type,
        string $referenceType,
        int $referenceId,
        ?User $actor = null,
    ): void {
        $today = now()->toDateString();

        $batches = InventoryBatch::query()
            ->where('product_variation_id', $variationId)
            ->where('status', InventoryBatchStatus::Active->value)
            ->where(function (Builder $query) use ($today): void {
                $query->whereNull('expires_at')->orWhereDate('expires_at', '>=', $today);
            })
            ->where('on_hand_quantity', '>', 0)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $remaining = InventoryQuantity::normalize($quantity, 'quantity');
        $recordedAt = now();

        foreach ($batches as $batch) {
            if (InventoryQuantity::isZero($remaining)) {
                break;
            }

            $before = InventoryQuantity::normalize($batch->on_hand_quantity, 'on_hand_quantity', allowZero: true);
            $deducted = bccomp($before, $remaining, 2) >= 0 ? $remaining : $before;
            $after = bcsub($before, $deducted, 2);

            $batch->forceFill([
                'on_hand_quantity' => $after,
                'status' => InventoryQuantity::isZero($after)
                    ? InventoryBatchStatus::Depleted
                    : InventoryBatchStatus::Active,
            ])->save();

            InventoryMovement::query()->create([
                'inventory_batch_id' => $batch->id,
                'inventory_location_id' => $batch->inventory_location_id,
                'product_variation_id' => $batch->product_variation_id,
                'type' => $type,
                'quantity' => $deducted,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => null,
                'recorded_by' => $actor?->id,
                'recorded_at' => $recordedAt,
            ]);

            $remaining = bcsub($remaining, $deducted, 2);
        }

        if (! InventoryQuantity::isZero($remaining)) {
            throw ValidationException::withMessages([
                'quantity' => 'Usable stock is insufficient to deduct this quantity.',
            ]);
        }
    }
}
