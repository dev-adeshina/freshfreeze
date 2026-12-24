<?php

namespace App\Domains\Referral\Actions;

use App\Domains\Referral\Models\ReferralAttribution;
use App\Domains\Referral\Models\ReferralCode;
use Illuminate\Validation\ValidationException;

class AttributeReferral
{
    public function handle(int $referredCustomerId, string $code): ?ReferralAttribution
    {
        $codeModel = ReferralCode::query()->where('code', $code)->first();
        if ($codeModel === null) {
            return null;
        }
        if ($codeModel->customer_id === $referredCustomerId) {
            throw ValidationException::withMessages(['code' => 'Self-referral is not allowed.']);
        }
        $existing = ReferralAttribution::query()->where('referred_customer_id', $referredCustomerId)->first();
        if ($existing !== null) {
            return $existing;
        }

        return ReferralAttribution::query()->create([
            'referred_customer_id' => $referredCustomerId,
            'referrer_customer_id' => $codeModel->customer_id,
            'code' => $code,
            'attributed_at' => now(),
        ]);
    }
}
