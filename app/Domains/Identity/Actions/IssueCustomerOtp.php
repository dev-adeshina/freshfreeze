<?php

namespace App\Domains\Identity\Actions;

use App\Enums\AccountType;
use App\Models\CustomerOtpCode;
use App\Models\User;
use App\Notifications\CustomerOtpNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class IssueCustomerOtp
{
    public function __construct(private RecordAuthenticationAudit $recordAuthenticationAudit) {}

    public function handle(string $phone, ?Request $request = null): void
    {
        $code = (string) random_int(100000, 999999);

        CustomerOtpCode::query()
            ->where('phone', $phone)
            ->whereNull('consumed_at')
            ->delete();

        CustomerOtpCode::query()->create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10),
            'ip_address' => $request?->ip(),
        ]);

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

            return;
        }

        $user->notify(new CustomerOtpNotification);

        $this->recordAuthenticationAudit->handle(
            event: 'customer.otp.requested',
            user: $user,
            accountType: AccountType::Customer->value,
            identifier: $phone,
            request: $request,
        );
    }
}
