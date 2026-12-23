<?php

namespace App\Domains\Order\Actions;

use App\Domains\Inventory\Actions\RecordPaidPreOrder;
use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmVerifiedOrderPayment
{
    public function __construct(private readonly RecordPaidPreOrder $recordPaidPreOrder) {}

    public function handle(PaymentTransaction $transaction, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($transaction, $actor): Order {
            $lockedTransaction = PaymentTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->status !== PaymentStatus::Success) {
                throw ValidationException::withMessages([
                    'payment' => 'Only a verified successful payment can confirm an order.',
                ]);
            }

            $order = Order::query()->whereKey($lockedTransaction->order_id)->lockForUpdate()->firstOrFail();

            if ($order->status === OrderStatus::Cancelled || ! $order->is_pre_order) {
                return $order;
            }

            if ($order->status === OrderStatus::PendingPayment) {
                $order->forceFill(['status' => OrderStatus::PaymentConfirmed])->save();
                $order->statusHistory()->create([
                    'from_status' => OrderStatus::PendingPayment,
                    'to_status' => OrderStatus::PaymentConfirmed,
                    'actor_id' => $actor?->id,
                ]);
            }

            $preOrderItems = $order->items()
                ->where('is_pre_order', true)
                ->with('preOrder')
                ->get();

            foreach ($preOrderItems as $item) {
                if ($item->preOrder === null) {
                    throw ValidationException::withMessages([
                        'order' => 'Every pre-order item must have its pre-order record.',
                    ]);
                }

                if ($item->preOrder->status === PreOrderStatus::AwaitingPayment) {
                    $this->recordPaidPreOrder->handle(
                        $item->preOrder,
                        $lockedTransaction->verified_at ?? now(),
                    );
                } elseif (! in_array($item->preOrder->status, [
                    PreOrderStatus::AwaitingStock,
                    PreOrderStatus::Released,
                ], true)) {
                    throw ValidationException::withMessages([
                        'order' => 'A pre-order item has an invalid payment state.',
                    ]);
                }
            }

            return $order->refresh();
        });
    }
}
