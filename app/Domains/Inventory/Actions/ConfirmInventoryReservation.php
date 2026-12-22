<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Enums\InventoryMovementType;
use App\Domains\Inventory\Enums\InventoryReservationStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Domains\Inventory\Models\InventoryReservation;
use App\Domains\Inventory\Queries\ListInventoryAvailability;
use App\Domains\Inventory\Support\InventoryQuantity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmInventoryReservation
{
    /**
     * @param  array{reference_type?: string|null, reference_id?: int|null}|null  $reference
     */
    public function handle(
        InventoryReservation $reservation,
        ?User $actor = null,
        ?array $reference = null,
        ?ListInventoryAvailability $listInventoryAvailability = null,
    ): InventoryReservation {
        $listInventoryAvailability ??= new ListInventoryAvailability;

        return DB::transaction(function () use (
            $reservation,
            $actor,
            $reference,
            $listInventoryAvailability,
        ): InventoryReservation {
            ProductVariation::query()
                ->whereKey($reservation->product_variation_id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked = InventoryReservation::query()
                ->whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === InventoryReservationStatus::Confirmed) {
                return $locked;
            }

            if ($locked->status !== InventoryReservationStatus::Active) {
                throw ValidationException::withMessages([
                    'reservation' => 'Only an active reservation can be confirmed.',
                ]);
            }

            if ($locked->expires_at !== null && ! $locked->expires_at->greaterThan(now())) {
                throw ValidationException::withMessages([
                    'reservation' => 'An expired reservation cannot be confirmed.',
                ]);
            }

            $availability = $listInventoryAvailability->forVariation($locked->product_variation_id, lock: true);
            $quantity = InventoryQuantity::normalize($locked->quantity, 'quantity');

            if (bccomp($availability['usable_on_hand'], $availability['reserved_quantity'], 2) < 0
                || bccomp($availability['reserved_quantity'], $quantity, 2) < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Usable stock is insufficient to confirm this reservation.',
                ]);
            }

            $this->deductFromUsableBatches($locked, $quantity, $actor);

            $updated = InventoryReservation::query()
                ->whereKey($locked->id)
                ->where('status', InventoryReservationStatus::Active->value)
                ->update([
                    'status' => InventoryReservationStatus::Confirmed,
                    'confirmed_at' => now(),
                    'reference_type' => $reference['reference_type'] ?? $locked->reference_type,
                    'reference_id' => $reference['reference_id'] ?? $locked->reference_id,
                ]);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'reservation' => 'This reservation has already changed state.',
                ]);
            }

            return $locked->refresh();
        });
    }

    private function deductFromUsableBatches(InventoryReservation $reservation, string $quantity, ?User $actor): void
    {
        $today = now()->toDateString();

        $batches = InventoryBatch::query()
            ->where('product_variation_id', $reservation->product_variation_id)
            ->where('status', InventoryBatchStatus::Active->value)
            ->where(function (Builder $query) use ($today): void {
                $query->whereNull('expires_at')->orWhereDate('expires_at', '>=', $today);
            })
            ->where('on_hand_quantity', '>', 0)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $remaining = $quantity;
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
                'type' => InventoryMovementType::ReservationConfirmed,
                'quantity' => $deducted,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference_type' => InventoryReservation::class,
                'reference_id' => $reservation->id,
                'notes' => null,
                'recorded_by' => $actor?->id,
                'recorded_at' => $recordedAt,
            ]);

            $remaining = bcsub($remaining, $deducted, 2);
        }

        if (! InventoryQuantity::isZero($remaining)) {
            throw ValidationException::withMessages([
                'quantity' => 'Usable stock is insufficient to confirm this reservation.',
            ]);
        }
    }
}
