<?php

namespace App\Domains\Fulfillment\Actions;

use App\Domains\Fulfillment\Models\FulfillmentItemRecord;
use App\Domains\Fulfillment\Queries\CheckOrderFulfillmentReadiness;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarkOrderItemPacked
{
    public function handle(
        OrderItem $orderItem,
        User $actor,
        CheckOrderFulfillmentReadiness $fulfillmentReadiness,
    ): FulfillmentItemRecord {
        if (! $actor->hasPermission('orders.manage')) {
            throw ValidationException::withMessages([
                'actor' => 'You are not authorized to manage order fulfilment.',
            ]);
        }

        return DB::transaction(function () use ($orderItem, $actor, $fulfillmentReadiness): FulfillmentItemRecord {
            $order = Order::query()->whereKey($orderItem->order_id)->lockForUpdate()->firstOrFail();
            $item = OrderItem::query()->whereKey($orderItem->id)->lockForUpdate()->firstOrFail();

            if (! $fulfillmentReadiness->isEligible($order)) {
                throw ValidationException::withMessages([
                    'item' => 'Only successfully paid and released orders can enter fulfilment.',
                ]);
            }

            if ($order->status !== OrderStatus::Packing) {
                throw ValidationException::withMessages([
                    'item' => 'Items can be packed only while the order is packing.',
                ]);
            }

            $record = FulfillmentItemRecord::query()
                ->where('order_item_id', $item->id)
                ->lockForUpdate()
                ->first();

            $latestMeasurement = $record?->measurements()->latest('id')->first();

            if ($record === null || $record->picked_at === null
                || $latestMeasurement === null
                || bccomp($latestMeasurement->measured_quantity, $item->requested_quantity, 2) !== 0) {
                throw ValidationException::withMessages([
                    'item' => 'The item must have an exact recorded measurement before packing.',
                ]);
            }

            if ($record->packed_at === null) {
                $record->forceFill(['packed_by' => $actor->id, 'packed_at' => now()])->save();
            }

            return $record;
        });
    }
}
