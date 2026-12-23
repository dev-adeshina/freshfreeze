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

class MarkOrderItemPicked
{
    public function handle(
        OrderItem $orderItem,
        User $actor,
        CheckOrderFulfillmentReadiness $fulfillmentReadiness,
    ): FulfillmentItemRecord {
        $this->authorize($actor);

        return DB::transaction(function () use ($orderItem, $actor, $fulfillmentReadiness): FulfillmentItemRecord {
            $order = Order::query()->whereKey($orderItem->order_id)->lockForUpdate()->firstOrFail();
            $item = OrderItem::query()->whereKey($orderItem->id)->lockForUpdate()->firstOrFail();

            if (! $fulfillmentReadiness->isEligible($order)) {
                throw ValidationException::withMessages([
                    'item' => 'Only successfully paid and released orders can enter fulfilment.',
                ]);
            }

            if ($order->status !== OrderStatus::Picking) {
                throw ValidationException::withMessages([
                    'item' => 'Items can be marked picked only while the order is picking.',
                ]);
            }

            $record = FulfillmentItemRecord::query()->firstOrCreate(
                ['order_item_id' => $item->id],
                ['picked_by' => $actor->id, 'picked_at' => now()],
            );

            if ($record->picked_at === null) {
                $record->forceFill(['picked_by' => $actor->id, 'picked_at' => now()])->save();
            }

            return $record;
        });
    }

    private function authorize(User $actor): void
    {
        if (! $actor->hasPermission('orders.manage')) {
            throw ValidationException::withMessages([
                'actor' => 'You are not authorized to manage order fulfilment.',
            ]);
        }
    }
}
