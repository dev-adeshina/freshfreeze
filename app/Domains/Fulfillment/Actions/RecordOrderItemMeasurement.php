<?php

namespace App\Domains\Fulfillment\Actions;

use App\Domains\Fulfillment\Models\FulfillmentItemRecord;
use App\Domains\Fulfillment\Models\FulfillmentMeasurement;
use App\Domains\Fulfillment\Queries\CheckOrderFulfillmentReadiness;
use App\Domains\Inventory\Support\InventoryQuantity;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordOrderItemMeasurement
{
    public function handle(
        OrderItem $orderItem,
        string $measuredQuantity,
        User $actor,
        CheckOrderFulfillmentReadiness $fulfillmentReadiness,
    ): FulfillmentMeasurement {
        if (! $actor->hasPermission('orders.manage')) {
            throw ValidationException::withMessages([
                'actor' => 'You are not authorized to manage order fulfilment.',
            ]);
        }

        $quantity = InventoryQuantity::normalize($measuredQuantity, 'measured_quantity');

        return DB::transaction(function () use ($orderItem, $quantity, $actor, $fulfillmentReadiness): FulfillmentMeasurement {
            $order = Order::query()->whereKey($orderItem->order_id)->lockForUpdate()->firstOrFail();
            $item = OrderItem::query()->whereKey($orderItem->id)->lockForUpdate()->firstOrFail();

            if (! $fulfillmentReadiness->isEligible($order)) {
                throw ValidationException::withMessages([
                    'measured_quantity' => 'Only successfully paid and released orders can enter fulfilment.',
                ]);
            }

            if ($order->status !== OrderStatus::Weighing) {
                throw ValidationException::withMessages([
                    'measured_quantity' => 'Measurements can be recorded only while the order is weighing.',
                ]);
            }

            $record = FulfillmentItemRecord::query()
                ->where('order_item_id', $item->id)
                ->lockForUpdate()
                ->first();

            if ($record === null || $record->picked_at === null) {
                throw ValidationException::withMessages([
                    'measured_quantity' => 'The item must be picked before it can be weighed.',
                ]);
            }

            if ($record->packed_at !== null) {
                throw ValidationException::withMessages([
                    'measured_quantity' => 'A packed item cannot be reweighed.',
                ]);
            }

            return $record->measurements()->create([
                'measured_quantity' => $quantity,
                'recorded_by' => $actor->id,
            ]);
        });
    }
}
