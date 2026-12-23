<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryMovementType;
use App\Domains\Inventory\Enums\PreOrderReleaseOutcome;
use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Inventory\Models\PreOrder;
use App\Domains\Inventory\Models\PreOrderReleaseAudit;
use App\Domains\Inventory\Queries\ListInventoryAvailability;
use App\Domains\Inventory\Support\InventoryQuantity;
use App\Domains\Order\Actions\TransitionOrderStatus;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReleasePreOrder
{
    public function __construct(private readonly TransitionOrderStatus $transitionOrderStatus) {}

    /**
     * Manually release an eligible paid pre-order in full, recording the stock-check result.
     *
     * Availability is re-checked from the database while holding the variation row lock so
     * stock changes between review and release cannot cause an oversell.
     */
    public function handle(
        PreOrder $preOrder,
        User $actor,
        ?ListInventoryAvailability $listInventoryAvailability = null,
        ?DeductUsableStock $deductUsableStock = null,
    ): PreOrder {
        if (! $actor->isStaff() || ! $actor->is_active) {
            throw ValidationException::withMessages([
                'actor' => 'An active staff member is required to release a pre-order.',
            ]);
        }

        $listInventoryAvailability ??= new ListInventoryAvailability;
        $deductUsableStock ??= new DeductUsableStock;

        $result = DB::transaction(function () use (
            $preOrder,
            $actor,
            $listInventoryAvailability,
            $deductUsableStock,
        ): array {
            ProductVariation::query()
                ->whereKey($preOrder->product_variation_id)
                ->lockForUpdate()
                ->firstOrFail();

            $linkedOrderItem = OrderItem::query()->where('pre_order_id', $preOrder->id)->first();
            $linkedOrder = $linkedOrderItem === null
                ? null
                : Order::query()->whereKey($linkedOrderItem->order_id)->lockForUpdate()->firstOrFail();

            $locked = PreOrder::query()
                ->whereKey($preOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === PreOrderStatus::Released) {
                return ['pre_order' => $locked, 'error' => null];
            }

            if (! $locked->isEligibleForQueue()) {
                return ['pre_order' => $locked, 'error' => 'Only a paid pre-order awaiting stock can be released.'];
            }

            if ($linkedOrder !== null
                && ($linkedOrder->status !== OrderStatus::PaymentConfirmed
                    || ! $linkedOrder->paymentTransactions()->where('status', PaymentStatus::Success->value)->exists())) {
                return ['pre_order' => $locked, 'error' => 'The linked order must have verified payment before its pre-order can be released.'];
            }

            $hasOlderPreOrder = PreOrder::query()
                ->where('status', PreOrderStatus::AwaitingStock->value)
                ->whereNotNull('paid_at')
                ->where('product_variation_id', $locked->product_variation_id)
                ->where(function (Builder $query) use ($locked): void {
                    $query->where('paid_at', '<', $locked->paid_at)
                        ->orWhere(function (Builder $query) use ($locked): void {
                            $query->where('paid_at', $locked->paid_at)
                                ->where('id', '<', $locked->id);
                        });
                })
                ->exists();

            if ($hasOlderPreOrder) {
                return ['pre_order' => $locked, 'error' => 'An older paid pre-order for this variation must be released first.'];
            }

            $stock = $listInventoryAvailability->forVariation($locked->product_variation_id, lock: true);
            $requestedQuantity = InventoryQuantity::normalize($locked->requested_quantity, 'requested_quantity');
            $hasFullQuantity = bccomp($stock['available_quantity'], $requestedQuantity, 2) >= 0;

            if (! $hasFullQuantity) {
                PreOrderReleaseAudit::query()->create([
                    'pre_order_id' => $locked->id,
                    'recorded_by' => $actor->id,
                    'requested_quantity' => $requestedQuantity,
                    'usable_on_hand' => $stock['usable_on_hand'],
                    'reserved_quantity' => $stock['reserved_quantity'],
                    'available_quantity' => $stock['available_quantity'],
                    'outcome' => PreOrderReleaseOutcome::InsufficientStock,
                ]);

                return ['pre_order' => $locked, 'error' => 'Insufficient available stock to release this pre-order in full.'];
            }

            $deductUsableStock->handle(
                $locked->product_variation_id,
                $requestedQuantity,
                InventoryMovementType::PreOrderReleased,
                PreOrder::class,
                $locked->id,
                $actor,
            );

            PreOrderReleaseAudit::query()->create([
                'pre_order_id' => $locked->id,
                'recorded_by' => $actor->id,
                'requested_quantity' => $requestedQuantity,
                'usable_on_hand' => $stock['usable_on_hand'],
                'reserved_quantity' => $stock['reserved_quantity'],
                'available_quantity' => $stock['available_quantity'],
                'outcome' => PreOrderReleaseOutcome::Released,
            ]);

            $updated = PreOrder::query()
                ->whereKey($locked->id)
                ->where('status', PreOrderStatus::AwaitingStock->value)
                ->update([
                    'status' => PreOrderStatus::Released,
                    'released_at' => now(),
                    'released_by' => $actor->id,
                ]);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'pre_order' => 'This pre-order has already changed state.',
                ]);
            }

            if ($linkedOrder !== null) {
                $hasUnreleasedOrderItem = $linkedOrder->items()
                    ->where('is_pre_order', true)
                    ->where(function ($query): void {
                        $query->whereDoesntHave('preOrder')
                            ->orWhereHas('preOrder', fn ($preOrders) => $preOrders->where('status', '!=', PreOrderStatus::Released->value));
                    })
                    ->exists();

                if (! $hasUnreleasedOrderItem) {
                    $this->transitionOrderStatus->handle($linkedOrder, OrderStatus::Accepted, $actor);
                }
            }

            return ['pre_order' => $locked->refresh(), 'error' => null];
        });

        if ($result['error'] !== null) {
            throw ValidationException::withMessages(['pre_order' => $result['error']]);
        }

        return $result['pre_order'];
    }
}
