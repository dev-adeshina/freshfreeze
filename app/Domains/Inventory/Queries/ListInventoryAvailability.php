<?php

namespace App\Domains\Inventory\Queries;

use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Enums\InventoryReservationStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryReservation;
use App\Domains\Inventory\Support\InventoryQuantity;
use Illuminate\Database\Eloquent\Builder;

class ListInventoryAvailability
{
    /**
     * Compute authoritative usable, reserved and available quantities from database records.
     *
     * @param  list<int>  $variationIds
     * @return array<int, array{usable_on_hand: string, reserved_quantity: string, available_quantity: string, in_stock: bool}>
     */
    public function handle(array $variationIds, bool $lock = false): array
    {
        $ids = array_values(array_unique(array_map('intval', $variationIds)));

        if ($ids === []) {
            return [];
        }

        $today = now()->toDateString();
        $now = now();

        $usable = InventoryBatch::query()
            ->select('product_variation_id')
            ->selectRaw('SUM(on_hand_quantity) as total')
            ->whereIn('product_variation_id', $ids)
            ->where('status', InventoryBatchStatus::Active->value)
            ->where(function (Builder $query) use ($today): void {
                $query->whereNull('expires_at')->orWhereDate('expires_at', '>=', $today);
            })
            ->groupBy('product_variation_id')
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())
            ->pluck('total', 'product_variation_id');

        $reserved = InventoryReservation::query()
            ->select('product_variation_id')
            ->selectRaw('SUM(quantity) as total')
            ->whereIn('product_variation_id', $ids)
            ->where('status', InventoryReservationStatus::Active->value)
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->groupBy('product_variation_id')
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())
            ->pluck('total', 'product_variation_id');

        $availability = [];

        foreach ($ids as $variationId) {
            $usableOnHand = InventoryQuantity::normalize((string) ($usable[$variationId] ?? '0.00'), 'usable_on_hand', allowZero: true);
            $reservedQuantity = InventoryQuantity::normalize((string) ($reserved[$variationId] ?? '0.00'), 'reserved_quantity', allowZero: true);
            $availableQuantity = bccomp($reservedQuantity, $usableOnHand, 2) >= 0
                ? '0.00'
                : bcsub($usableOnHand, $reservedQuantity, 2);

            $availability[$variationId] = [
                'usable_on_hand' => $usableOnHand,
                'reserved_quantity' => $reservedQuantity,
                'available_quantity' => $availableQuantity,
                'in_stock' => bccomp($availableQuantity, '0.00', 2) > 0,
            ];
        }

        return $availability;
    }

    /**
     * @return array{usable_on_hand: string, reserved_quantity: string, available_quantity: string, in_stock: bool}
     */
    public function forVariation(int $variationId, bool $lock = false): array
    {
        return $this->handle([$variationId], $lock)[$variationId] ?? [
            'usable_on_hand' => '0.00',
            'reserved_quantity' => '0.00',
            'available_quantity' => '0.00',
            'in_stock' => false,
        ];
    }
}
