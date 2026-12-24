<?php

namespace App\Domains\Referral\Actions;

use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Referral\Models\ReferralAttribution;
use App\Domains\Referral\Models\ReferralReward;
use Illuminate\Support\Facades\DB;

class ProcessQualifyingPurchase
{
    public const THRESHOLD_KOBO = 2000000;

    public function handle(Order $order): ?ReferralReward
    {
        if ($order->status !== OrderStatus::Delivered) {
            return null;
        }
        if ($order->total_kobo < self::THRESHOLD_KOBO) {
            return null;
        }
        $attribution = ReferralAttribution::query()->where('referred_customer_id', $order->customer_id)->first();
        if ($attribution === null) {
            return null;
        }

        return DB::transaction(function () use ($order, $attribution) {
            $existing = ReferralReward::query()->where('qualifying_order_id', $order->id)->first();
            if ($existing !== null) {
                return $existing;
            }

            return ReferralReward::query()->create([
                'referrer_customer_id' => $attribution->referrer_customer_id,
                'referred_customer_id' => $order->customer_id,
                'qualifying_order_id' => $order->id,
                'amount_kobo' => 100000,
                'status' => 'issued',
                'issued_at' => now(),
            ]);
        });
    }
}
