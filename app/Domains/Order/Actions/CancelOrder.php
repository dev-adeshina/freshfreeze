<?php

namespace App\Domains\Order\Actions;

use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelOrder
{
    public function handle(Order $order, User $actor, ?string $reason = null): Order
    {
        if (! $actor->isCustomer() && ! $actor->hasPermission('orders.manage')) {
            throw ValidationException::withMessages([
                'actor' => 'You are not authorized to cancel orders.',
            ]);
        }

        return DB::transaction(function () use ($order, $actor, $reason): Order {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $isCustomerCancellation = $actor->isCustomer();

            if ($isCustomerCancellation && (! $lockedOrder->belongsToCustomer($actor)
                || $lockedOrder->status !== OrderStatus::PendingPayment
                || $lockedOrder->paymentTransactions()->where('status', PaymentStatus::Success->value)->exists())) {
                throw ValidationException::withMessages([
                    'order' => 'Only your own unpaid order can be cancelled.',
                ]);
            }

            if (! $isCustomerCancellation && $lockedOrder->is_pre_order) {
                throw ValidationException::withMessages([
                    'order' => 'Staff pre-order cancellation is unavailable until stock and payment handling is defined.',
                ]);
            }

            if (! $lockedOrder->status->isBeforeDispatch()) {
                throw ValidationException::withMessages([
                    'order' => 'This order can no longer be cancelled.',
                ]);
            }

            $previousStatus = $lockedOrder->status;
            $lockedOrder->forceFill(['status' => OrderStatus::Cancelled])->save();
            $lockedOrder->statusHistory()->create([
                'from_status' => $previousStatus,
                'to_status' => OrderStatus::Cancelled,
                'actor_id' => $actor->id,
                'reason' => $reason,
            ]);

            return $lockedOrder->refresh();
        });
    }
}
