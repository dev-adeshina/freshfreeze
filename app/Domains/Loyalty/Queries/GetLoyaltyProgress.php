<?php

namespace App\Domains\Loyalty\Queries;

use App\Domains\Loyalty\Models\LoyaltyQualifyingOrder;
use App\Domains\Loyalty\Models\LoyaltyReward;

class GetLoyaltyProgress
{
    public function handle(int $customerId): array
    {
        $count = LoyaltyQualifyingOrder::query()->where('customer_id', $customerId)->count();
        $rewards = LoyaltyReward::query()->where('customer_id', $customerId)->orderBy('issued_at')->get();

        return [
            'qualifying_orders' => $count,
            'threshold' => 10,
            'rewards_issued' => $rewards->count(),
            'rewards_redeemed' => $rewards->where('status', 'redeemed')->count(),
            'rewards_available' => $rewards->where('status', 'issued')->count(),
            'rewards' => $rewards,
        ];
    }
}
