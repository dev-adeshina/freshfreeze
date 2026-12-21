<?php

namespace App\Domains\Identity\Actions;

use App\Enums\AccountType;
use App\Models\CustomerOtpCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class VerifyCustomerOtp
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(private RecordAuthenticationAudit $recordAuthenticationAudit) {}

    public function handle(string $phone, string $code, ?Request $request = null): User
    {
        $otp = CustomerOtpCode::query()
            ->where('phone', $phone)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        $tooManyAttempts = $otp !== null && $otp->attempts >= self::MAX_ATTEMPTS;

        if ($tooManyAttempts || ! $otp || $otp->expires_at->isPast() || ! Hash::check($code, $otp->code_hash)) {
            if ($otp && $otp->expires_at->isFuture() && ! $tooManyAttempts) {
                $otp->increment('attempts');
            }

            $this->recordAuthenticationAudit->handle(
                event: 'customer.otp.failed',
                accountType: AccountType::Customer->value,
                identifier: $phone,
                request: $request,
                metadata: $tooManyAttempts ? ['reason' => 'too_many_attempts'] : [],
            );

            throw ValidationException::withMessages([
                'code' => ['The provided code is invalid or expired.'],
            ]);
        }

        $otp->forceFill(['consumed_at' => now()])->save();

        $user = User::query()->firstOrCreate(
            ['phone' => $phone],
            ['account_type' => AccountType::Customer, 'is_active' => true],
        );

        if (! $user->isCustomer() || ! $user->is_active) {
            $this->recordAuthenticationAudit->handle(
                event: 'customer.otp.denied',
                user: $user,
                accountType: AccountType::Customer->value,
                identifier: $phone,
                request: $request,
                metadata: ['reason' => 'inactive_or_wrong_context'],
            );

            throw ValidationException::withMessages([
                'phone' => ['This account cannot sign in here.'],
            ]);
        }

        if ($user->phone_verified_at === null) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }

        $this->recordAuthenticationAudit->handle(
            event: 'customer.otp.verified',
            user: $user,
            accountType: AccountType::Customer->value,
            identifier: $phone,
            request: $request,
        );

        return $user;
    }
}
