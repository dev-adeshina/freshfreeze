<?php

namespace App\Domains\Inventory\Queries;

use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Inventory\Models\PreOrder;
use App\Domains\Inventory\Support\InventoryQuantity;

class ListOutstandingPreOrders
{
    /**
     * @return list<array{
     *     position: int,
     *     pre_order: PreOrder,
     *     requested_quantity: string,
     *     usable_on_hand: string,
     *     reserved_quantity: string,
     *     available_quantity: string,
     *     in_stock: bool,
     *     blocked_by_older_pre_order: bool,
     *     can_release: bool
     * }>
     */
    public function handle(?ListInventoryAvailability $listInventoryAvailability = null): array
    {
        $listInventoryAvailability ??= new ListInventoryAvailability;

        $preOrders = PreOrder::query()
            ->with(['variation.product:id,name', 'customer:id,name', 'releaser:id,name'])
            ->where('status', PreOrderStatus::AwaitingStock->value)
            ->whereNotNull('paid_at')
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        if ($preOrders->isEmpty()) {
            return [];
        }

        $availability = $listInventoryAvailability->handle(
            $preOrders->pluck('product_variation_id')->unique()->sort()->values()->all(),
        );

        $seenVariations = [];
        $rows = [];

        foreach ($preOrders as $index => $preOrder) {
            $variationId = $preOrder->product_variation_id;
            $stock = $availability[$variationId] ?? [
                'usable_on_hand' => '0.00',
                'reserved_quantity' => '0.00',
                'available_quantity' => '0.00',
                'in_stock' => false,
            ];
            $requestedQuantity = InventoryQuantity::normalize($preOrder->requested_quantity, 'requested_quantity');
            $blockedByOlder = isset($seenVariations[$variationId]);
            $seenVariations[$variationId] = true;

            $rows[] = [
                'position' => $index + 1,
                'pre_order' => $preOrder,
                'requested_quantity' => $requestedQuantity,
                'usable_on_hand' => $stock['usable_on_hand'],
                'reserved_quantity' => $stock['reserved_quantity'],
                'available_quantity' => $stock['available_quantity'],
                'in_stock' => $stock['in_stock'],
                'blocked_by_older_pre_order' => $blockedByOlder,
                'can_release' => ! $blockedByOlder
                    && bccomp($stock['available_quantity'], $requestedQuantity, 2) >= 0,
            ];
        }

        return $rows;
    }
}
