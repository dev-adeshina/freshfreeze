<?php

namespace App\Domains\Fulfillment\Queries;

use App\Domains\Fulfillment\Models\FulfillmentItemRecord;
use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Payment\Enums\PaymentStatus;

class CheckOrderFulfillmentReadiness
{
    public function isEligible(Order $order): bool
    {
        if (! $order->paymentTransactions()->where('status', PaymentStatus::Success->value)->exists()) {
            return false;
        }

        return ! $order->items()
            ->where('is_pre_order', true)
            ->where(function ($query): void {
                $query->whereDoesntHave('preOrder')
                    ->orWhereHas('preOrder', fn ($preOrders) => $preOrders->where('status', '!=', PreOrderStatus::Released->value));
            })
            ->exists();
    }

    public function allItemsPicked(Order $order): bool
    {
        return ! $order->items()
            ->whereDoesntHave('fulfillmentRecord', fn ($query) => $query->whereNotNull('picked_at'))
            ->exists();
    }

    public function allMeasurementsExact(Order $order): bool
    {
        $items = $order->items()->get(['id', 'requested_quantity']);
        $records = FulfillmentItemRecord::query()
            ->whereIn('order_item_id', $items->pluck('id'))
            ->with('measurements')
            ->get()
            ->keyBy('order_item_id');

        foreach ($items as $item) {
            $latestMeasurement = $records->get($item->id)?->measurements->sortByDesc('id')->first();

            if ($latestMeasurement === null
                || bccomp($latestMeasurement->measured_quantity, $item->requested_quantity, 2) !== 0) {
                return false;
            }
        }

        return true;
    }

    public function allItemsPacked(Order $order): bool
    {
        return ! $order->items()
            ->whereDoesntHave('fulfillmentRecord', fn ($query) => $query->whereNotNull('packed_at'))
            ->exists();
    }
}
