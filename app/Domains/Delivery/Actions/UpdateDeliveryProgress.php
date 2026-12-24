<?php

namespace App\Domains\Delivery\Actions;

use App\Domains\Delivery\Enums\DeliveryStatus;
use App\Domains\Delivery\Models\DeliveryAssignment;
use App\Domains\Delivery\Models\DeliveryAssignmentHistory;
use App\Domains\Fulfillment\Queries\CheckOrderFulfillmentReadiness;
use App\Domains\Loyalty\Actions\RecordQualifyingOrder;
use App\Domains\Order\Actions\TransitionOrderStatus;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Referral\Actions\ProcessQualifyingPurchase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateDeliveryProgress
{
    public function __construct(
        private readonly CheckOrderFulfillmentReadiness $fulfillmentReadiness,
        private readonly TransitionOrderStatus $transitionOrderStatus,
    ) {}

    public function handle(
        DeliveryAssignment $assignment,
        DeliveryStatus $nextStatus,
        User $actor,
    ): DeliveryAssignment {
        $this->authorize($actor);

        return DB::transaction(function () use ($assignment, $nextStatus, $actor): DeliveryAssignment {
            $orderId = DeliveryAssignment::query()->whereKey($assignment->id)->value('order_id');
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            $lockedAssignment = DeliveryAssignment::query()
                ->whereKey($assignment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedAssignment->is_current) {
                throw ValidationException::withMessages([
                    'assignment' => 'Only the current delivery assignment can be progressed.',
                ]);
            }

            if (! $this->fulfillmentReadiness->isEligible($order)) {
                throw ValidationException::withMessages([
                    'order' => 'The order is no longer eligible for delivery.',
                ]);
            }

            if (! in_array($nextStatus, $lockedAssignment->status->allowedNextStatuses(), true)) {
                throw ValidationException::withMessages([
                    'status' => 'Delivery status must follow the assigned, dispatched, on-the-way, delivered progression.',
                ]);
            }

            if ($nextStatus === DeliveryStatus::Dispatched
                && ($order->status !== OrderStatus::RiderAssigned
                    || ! $order->items()->exists()
                    || ! $this->fulfillmentReadiness->allItemsPacked($order))) {
                throw ValidationException::withMessages([
                    'status' => 'Only a fully packed order with an assigned rider can be dispatched.',
                ]);
            }

            if (in_array($nextStatus, [DeliveryStatus::OnTheWay, DeliveryStatus::Delivered], true)
                && $order->status !== OrderStatus::Dispatched) {
                throw ValidationException::withMessages([
                    'status' => 'An order must be dispatched before it can progress further.',
                ]);
            }

            $previousStatus = $lockedAssignment->status;
            $timestamp = now();
            $lockedAssignment->forceFill([
                'status' => $nextStatus,
                'dispatched_at' => $nextStatus === DeliveryStatus::Dispatched ? $timestamp : $lockedAssignment->dispatched_at,
                'on_the_way_at' => $nextStatus === DeliveryStatus::OnTheWay ? $timestamp : $lockedAssignment->on_the_way_at,
                'delivered_at' => $nextStatus === DeliveryStatus::Delivered ? $timestamp : null,
            ])->save();

            DeliveryAssignmentHistory::query()->create([
                'delivery_assignment_id' => $lockedAssignment->id,
                'order_id' => $order->id,
                'actor_id' => $actor->id,
                'from_rider_id' => $lockedAssignment->rider_id,
                'to_rider_id' => $lockedAssignment->rider_id,
                'event' => 'status_changed',
                'from_status' => $previousStatus,
                'to_status' => $nextStatus,
                'estimated_delivery_at' => $lockedAssignment->estimated_delivery_at,
            ]);

            if (in_array($nextStatus, [DeliveryStatus::Dispatched, DeliveryStatus::Delivered], true)) {
                $nextOrderStatus = $nextStatus === DeliveryStatus::Dispatched
                    ? OrderStatus::Dispatched
                    : OrderStatus::Delivered;

                $this->transitionOrderStatus->handle($order, $nextOrderStatus, $actor);

                if ($nextStatus === DeliveryStatus::Delivered) {
                    app(RecordQualifyingOrder::class)->handle($order->refresh());
                    app(ProcessQualifyingPurchase::class)->handle($order->refresh());
                }
            }

            return $lockedAssignment->refresh();
        });
    }

    private function authorize(User $actor): void
    {
        if (! $actor->isStaff() || ! $actor->is_active || ! $actor->hasPermission('delivery.manage')) {
            throw ValidationException::withMessages([
                'actor' => 'You are not authorized to update delivery progress.',
            ])->status(403);
        }
    }
}
