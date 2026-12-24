<?php

namespace App\Domains\Loyalty\Actions;

use App\Domains\Loyalty\Models\LoyaltyReward;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RedeemLoyaltyReward
{
    public function handle(int $rewardId, int $staffId): LoyaltyReward
    {
        return DB::transaction(function () use ($rewardId, $staffId) {
            $reward = LoyaltyReward::query()->lockForUpdate()->findOrFail($rewardId);
            if ($reward->status !== 'issued') {
                throw ValidationException::withMessages(['reward' => 'Reward is not redeemable.']);
            }
            $reward->forceFill([
                'status' => 'redeemed',
                'redeemed_at' => now(),
                'redeemed_by' => $staffId,
            ])->save();

            return $reward->refresh();
        });
    }
}
