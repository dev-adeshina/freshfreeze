<?php

namespace App\Domains\Loyalty\Actions;

use App\Domains\Loyalty\Models\LoyaltyQualifyingOrder;
use App\Domains\Loyalty\Models\LoyaltyReward;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use Illuminate\Support\Facades\DB;

class RecordQualifyingOrder
{
    public function handle(Order $order): ?LoyaltyQualifyingOrder
    {
        if ($order->status !== OrderStatus::Delivered) {
            return null;
        }
        if ($order->is_pre_order) {
            return null;
        }

        return DB::transaction(function () use ($order) {
            $existing = LoyaltyQualifyingOrder::query()->where('order_id', $order->id)->first();
            if ($existing !== null) {
                return $existing;
            }

            $record = LoyaltyQualifyingOrder::query()->create([
                'customer_id' => $order->customer_id,
                'order_id' => $order->id,
                'qualified_at' => $order->updated_at ?? now(),
            ]);

            $this->maybeIssueReward($order->customer_id);

            return $record;
        });
    }

    private function maybeIssueReward(int $customerId): void
    {
        $count = LoyaltyQualifyingOrder::query()->where('customer_id', $customerId)->count();
        $issued = LoyaltyReward::query()->where('customer_id', $customerId)->count();
        $threshold = 10;
        $earnedCycles = intdiv($count, $threshold);
        while ($issued < $earnedCycles) {
            LoyaltyReward::query()->create([
                'customer_id' => $customerId,
                'reward_type' => 'chicken_1kg',
                'status' => 'issued',
                'issued_at' => now(),
            ]);
            $issued++;
        }
    }
}
