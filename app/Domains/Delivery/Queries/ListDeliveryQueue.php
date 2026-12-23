<?php

namespace App\Domains\Delivery\Queries;

use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Payment\Enums\PaymentStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListDeliveryQueue
{
    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function handle(): LengthAwarePaginator
    {
        return Order::query()
            ->whereIn('status', [
                OrderStatus::Packing,
                OrderStatus::RiderAssigned,
                OrderStatus::Dispatched,
            ])
            ->whereHas('paymentTransactions', fn ($query) => $query->where('status', PaymentStatus::Success->value))
            ->whereDoesntHave('items', fn ($items) => $items
                ->where('is_pre_order', true)
                ->where(function ($preOrders): void {
                    $preOrders->whereDoesntHave('preOrder')
                        ->orWhereHas('preOrder', fn ($query) => $query->where('status', '!=', PreOrderStatus::Released->value));
                }))
            ->whereDoesntHave('items', fn ($items) => $items->whereDoesntHave(
                'fulfillmentRecord',
                fn ($record) => $record->whereNotNull('packed_at'),
            ))
            ->whereHas('items')
            ->with([
                'items:id,order_id',
                'deliveryAssignments' => fn ($assignments) => $assignments
                    ->with([
                        'rider',
                        'assigner:id,name',
                        'histories.actor:id,name',
                        'histories.previousRider:id,name',
                        'histories.rider:id,name',
                    ])
                    ->orderBy('id'),
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();
    }
}
