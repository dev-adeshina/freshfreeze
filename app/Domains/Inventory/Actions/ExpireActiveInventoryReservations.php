<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryReservationStatus;
use App\Domains\Inventory\Models\InventoryReservation;
use Illuminate\Support\Facades\DB;

class ExpireActiveInventoryReservations
{
    public function handle(): int
    {
        return DB::transaction(function (): int {
            $due = InventoryReservation::query()
                ->where('status', InventoryReservationStatus::Active->value)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->get();

            if ($due->isEmpty()) {
                return 0;
            }

            $variationIds = $due->pluck('product_variation_id')->unique()->sort()->values()->all();

            ProductVariation::query()
                ->whereIn('id', $variationIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            return InventoryReservation::query()
                ->where('status', InventoryReservationStatus::Active->value)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->update([
                    'status' => InventoryReservationStatus::Expired,
                    'expired_at' => now(),
                ]);
        });
    }
}
