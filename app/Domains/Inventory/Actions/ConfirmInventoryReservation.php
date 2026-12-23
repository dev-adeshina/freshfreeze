<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryMovementType;
use App\Domains\Inventory\Enums\InventoryReservationStatus;
use App\Domains\Inventory\Models\InventoryReservation;
use App\Domains\Inventory\Queries\ListInventoryAvailability;
use App\Domains\Inventory\Support\InventoryQuantity;
use App\Models\User;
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
        ?DeductUsableStock $deductUsableStock = null,
    ): InventoryReservation {
        $listInventoryAvailability ??= new ListInventoryAvailability;
        $deductUsableStock ??= new DeductUsableStock;

        return DB::transaction(function () use (
            $reservation,
            $actor,
            $reference,
            $listInventoryAvailability,
            $deductUsableStock,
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

            $deductUsableStock->handle(
                $locked->product_variation_id,
                $quantity,
                InventoryMovementType::ReservationConfirmed,
                InventoryReservation::class,
                $locked->id,
                $actor,
            );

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
}
