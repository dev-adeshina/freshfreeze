<?php

namespace App\Domains\Referral\Actions;

use App\Domains\Referral\Models\ReferralReward;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RedeemReferralReward
{
    public function handle(int $rewardId, int $orderId): ReferralReward
    {
        return DB::transaction(function () use ($rewardId, $orderId) {
            $reward = ReferralReward::query()->lockForUpdate()->findOrFail($rewardId);
            if ($reward->status !== 'issued') {
                throw ValidationException::withMessages(['reward' => 'Reward is not redeemable.']);
            }
            $reward->forceFill([
                'status' => 'redeemed',
                'redeemed_at' => now(),
                'redeemed_order_id' => $orderId,
            ])->save();

            return $reward->refresh();
        });
    }
}
