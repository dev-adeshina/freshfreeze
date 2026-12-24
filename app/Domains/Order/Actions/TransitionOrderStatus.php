<?php

namespace App\Domains\Order\Actions;

use App\Domains\Delivery\Enums\DeliveryStatus;
use App\Domains\Fulfillment\Queries\CheckOrderFulfillmentReadiness;
use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Events\OrderStatusChanged;
use App\Domains\Order\Models\Order;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransitionOrderStatus
{
    public function __construct(private CheckOrderFulfillmentReadiness $fulfillmentReadiness) {}

    public function handle(Order $order, OrderStatus $nextStatus, User $actor): Order
    {
        return DB::transaction(function () use ($order, $nextStatus, $actor): Order {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $currentStatus = $lockedOrder->status;
            $canManageOrder = $actor->hasPermission('orders.manage');
            $canManageDelivery = in_array($nextStatus, [
                OrderStatus::RiderAssigned,
                OrderStatus::Dispatched,
                OrderStatus::Delivered,
            ], true) && $actor->hasPermission('delivery.manage');
            $canAcceptReleasedPreOrder = $nextStatus === OrderStatus::Accepted
                && $lockedOrder->is_pre_order
                && $actor->hasPermission('orders.release-preorder');

            if (! $canManageOrder && ! $canManageDelivery && ! $canAcceptReleasedPreOrder) {
                throw ValidationException::withMessages([
                    'actor' => 'You are not authorized to manage orders.',
                ]);
            }

            if (! in_array($nextStatus, $currentStatus->allowedNextStatuses(), true)) {
                throw ValidationException::withMessages([
                    'status' => "An order cannot move from {$currentStatus->value} to {$nextStatus->value}.",
                ]);
            }

            if ($nextStatus === OrderStatus::PaymentConfirmed
                && ! $lockedOrder->paymentTransactions()->where('status', PaymentStatus::Success->value)->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'A successful payment is required before confirming payment.',
                ]);
            }

            if ($nextStatus === OrderStatus::Accepted && $lockedOrder->is_pre_order) {
                $hasUnreleasedPreOrder = $lockedOrder->items()
                    ->where('is_pre_order', true)
                    ->whereHas('preOrder', fn ($query) => $query->where('status', '!=', PreOrderStatus::Released->value))
                    ->exists();

                if ($hasUnreleasedPreOrder) {
                    throw ValidationException::withMessages([
                        'status' => 'Pre-order items must be manually released before the order is accepted.',
                    ]);
                }
            }

            if ($nextStatus === OrderStatus::RiderAssigned
                && ! $lockedOrder->currentDeliveryAssignment()
                    ->where('status', DeliveryStatus::Assigned->value)
                    ->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'An active rider assignment is required before the order can enter delivery.',
                ]);
            }

            if ($nextStatus === OrderStatus::Weighing
                && ! $this->fulfillmentReadiness->allItemsPicked($lockedOrder)) {
                throw ValidationException::withMessages([
                    'status' => 'Every order item must be marked picked before weighing can begin.',
                ]);
            }

            if ($nextStatus === OrderStatus::Packing
                && ! $this->fulfillmentReadiness->allMeasurementsExact($lockedOrder)) {
                throw ValidationException::withMessages([
                    'status' => 'Every order item must have an exact measurement before packing can begin.',
                ]);
            }

            if ($nextStatus === OrderStatus::RiderAssigned
                && (! $lockedOrder->items()->exists() || ! $this->fulfillmentReadiness->allItemsPacked($lockedOrder))) {
                throw ValidationException::withMessages([
                    'status' => 'Every order item must be packed before it can be handed to delivery.',
                ]);
            }

            if ($nextStatus === OrderStatus::Dispatched
                && ! $lockedOrder->currentDeliveryAssignment()
                    ->where('status', DeliveryStatus::Dispatched->value)
                    ->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Delivery progression must be dispatched before the order is dispatched.',
                ]);
            }

            if ($nextStatus === OrderStatus::Dispatched
                && (! $lockedOrder->items()->exists() || ! $this->fulfillmentReadiness->allItemsPacked($lockedOrder))) {
                throw ValidationException::withMessages([
                    'status' => 'Every order item must remain packed before dispatch.',
                ]);
            }

            if ($nextStatus === OrderStatus::Delivered
                && ! $lockedOrder->currentDeliveryAssignment()
                    ->where('status', DeliveryStatus::Delivered->value)
                    ->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Delivery progression must be delivered before the order is delivered.',
                ]);
            }

            $lockedOrder->forceFill(['status' => $nextStatus])->save();
            $lockedOrder->statusHistory()->create([
                'from_status' => $currentStatus,
                'to_status' => $nextStatus,
                'actor_id' => $actor->id,
            ]);

            OrderStatusChanged::dispatch($lockedOrder->id, $currentStatus, $nextStatus);

            return $lockedOrder->refresh();
        });
    }
}
