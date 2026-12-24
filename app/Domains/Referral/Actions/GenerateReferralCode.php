<?php

namespace App\Domains\Referral\Actions;

use App\Domains\Referral\Models\ReferralCode;
use Illuminate\Support\Str;

class GenerateReferralCode
{
    public function handle(int $customerId): ReferralCode
    {
        $existing = ReferralCode::query()->where('customer_id', $customerId)->first();
        if ($existing !== null) {
            return $existing;
        }
        do {
            $code = 'FF'.strtoupper(Str::random(6));
        } while (ReferralCode::query()->where('code', $code)->exists());

        return ReferralCode::query()->create(['customer_id' => $customerId, 'code' => $code]);
    }
}
