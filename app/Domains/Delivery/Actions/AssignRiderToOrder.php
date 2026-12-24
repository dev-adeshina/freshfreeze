<?php

namespace App\Domains\Delivery\Actions;

use App\Domains\Delivery\Enums\DeliveryStatus;
use App\Domains\Delivery\Events\RiderAssigned;
use App\Domains\Delivery\Models\DeliveryAssignment;
use App\Domains\Delivery\Models\DeliveryAssignmentHistory;
use App\Domains\Delivery\Models\Rider;
use App\Domains\Fulfillment\Queries\CheckOrderFulfillmentReadiness;
use App\Domains\Order\Actions\TransitionOrderStatus;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignRiderToOrder
{
    public function __construct(
        private readonly CheckOrderFulfillmentReadiness $fulfillmentReadiness,
        private readonly TransitionOrderStatus $transitionOrderStatus,
    ) {}

    public function handle(
        Order $order,
        Rider $rider,
        User $actor,
        ?DateTimeInterface $estimatedDeliveryAt = null,
    ): DeliveryAssignment {
        $this->authorize($actor);

        return DB::transaction(function () use ($order, $rider, $actor, $estimatedDeliveryAt): DeliveryAssignment {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $lockedRider = Rider::query()->whereKey($rider->id)->lockForUpdate()->firstOrFail();

            if (! $lockedRider->is_active) {
                throw ValidationException::withMessages([
                    'rider_id' => 'Only an active rider can be assigned.',
                ]);
            }

            if (! $this->fulfillmentReadiness->isEligible($lockedOrder)) {
                throw ValidationException::withMessages([
                    'order' => 'A paid order with all pre-order items released is required for delivery.',
                ]);
            }

            if (! $lockedOrder->items()->exists() || ! $this->fulfillmentReadiness->allItemsPacked($lockedOrder)) {
                throw ValidationException::withMessages([
                    'order' => 'Every item on the order must be packed before a rider can be assigned.',
                ]);
            }

            if ($lockedOrder->status === OrderStatus::Packing) {
                $currentAssignment = null;
                $status = DeliveryStatus::Assigned;
            } elseif (in_array($lockedOrder->status, [OrderStatus::RiderAssigned, OrderStatus::Dispatched], true)) {
                $currentAssignment = $lockedOrder->currentDeliveryAssignment()->lockForUpdate()->first();

                if ($currentAssignment === null || $currentAssignment->status === DeliveryStatus::Delivered) {
                    throw ValidationException::withMessages([
                        'order' => 'The order does not have an active delivery assignment to change.',
                    ]);
                }

                $status = $currentAssignment->status;
            } else {
                throw ValidationException::withMessages([
                    'order' => 'Only a packed order in active delivery progression can be assigned.',
                ]);
            }

            $currentEta = $currentAssignment?->estimated_delivery_at;
            $etaChanged = $currentAssignment !== null && (
                ($currentEta === null) !== ($estimatedDeliveryAt === null)
                || ($currentEta !== null && $estimatedDeliveryAt !== null && ! $currentEta->equalTo($estimatedDeliveryAt))
            );

            if ($currentAssignment !== null && $currentAssignment->rider_id === $lockedRider->id && ! $etaChanged) {
                return $currentAssignment;
            }

            if ($currentAssignment !== null && $currentAssignment->rider_id === $lockedRider->id) {
                $currentAssignment->forceFill([
                    'estimated_delivery_at' => $estimatedDeliveryAt,
                ])->save();
                $this->recordHistory(
                    $currentAssignment,
                    $actor,
                    'eta_updated',
                    $lockedRider->id,
                    $lockedRider->id,
                    $status,
                    $status,
                    $estimatedDeliveryAt,
                );

                return $currentAssignment->refresh();
            }

            $previousRiderId = $currentAssignment?->rider_id;

            if ($currentAssignment !== null) {
                $currentAssignment->forceFill(['is_current' => false])->save();
            }

            $assignment = DeliveryAssignment::query()->create([
                'order_id' => $lockedOrder->id,
                'rider_id' => $lockedRider->id,
                'assigned_by' => $actor->id,
                'status' => $status,
                'estimated_delivery_at' => $estimatedDeliveryAt,
                'dispatched_at' => $currentAssignment?->dispatched_at,
                'on_the_way_at' => $currentAssignment?->on_the_way_at,
                'delivered_at' => null,
                'is_current' => true,
                'assigned_at' => now(),
            ]);

            $this->recordHistory(
                $assignment,
                $actor,
                $currentAssignment === null ? 'assigned' : 'reassigned',
                $previousRiderId,
                $lockedRider->id,
                $currentAssignment?->status,
                $status,
                $estimatedDeliveryAt,
            );

            RiderAssigned::dispatch($assignment->id);

            if ($lockedOrder->status === OrderStatus::Packing) {
                $this->transitionOrderStatus->handle($lockedOrder, OrderStatus::RiderAssigned, $actor);
            }

            return $assignment->refresh();
        });
    }

    private function authorize(User $actor): void
    {
        if (! $actor->isStaff() || ! $actor->is_active || ! $actor->hasPermission('delivery.manage')) {
            throw ValidationException::withMessages([
                'actor' => 'You are not authorized to assign delivery riders.',
            ])->status(403);
        }
    }

    private function recordHistory(
        DeliveryAssignment $assignment,
        User $actor,
        string $event,
        ?int $fromRiderId,
        int $toRiderId,
        ?DeliveryStatus $fromStatus,
        DeliveryStatus $toStatus,
        ?DateTimeInterface $estimatedDeliveryAt,
    ): void {
        DeliveryAssignmentHistory::query()->create([
            'delivery_assignment_id' => $assignment->id,
            'order_id' => $assignment->order_id,
            'actor_id' => $actor->id,
            'from_rider_id' => $fromRiderId,
            'to_rider_id' => $toRiderId,
            'event' => $event,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'estimated_delivery_at' => $estimatedDeliveryAt,
        ]);
    }
}
