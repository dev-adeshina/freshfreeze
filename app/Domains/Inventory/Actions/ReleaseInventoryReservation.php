<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryReservationStatus;
use App\Domains\Inventory\Models\InventoryReservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReleaseInventoryReservation
{
    public function handle(InventoryReservation $reservation): InventoryReservation
    {
        return DB::transaction(function () use ($reservation): InventoryReservation {
            ProductVariation::query()
                ->whereKey($reservation->product_variation_id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked = InventoryReservation::query()
                ->whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($locked->status, [
                InventoryReservationStatus::Released,
                InventoryReservationStatus::Expired,
            ], true)) {
                return $locked;
            }

            if ($locked->status !== InventoryReservationStatus::Active) {
                throw ValidationException::withMessages([
                    'reservation' => 'Only an active reservation can be released.',
                ]);
            }

            $updated = InventoryReservation::query()
                ->whereKey($locked->id)
                ->where('status', InventoryReservationStatus::Active->value)
                ->update([
                    'status' => InventoryReservationStatus::Released,
                    'released_at' => now(),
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
