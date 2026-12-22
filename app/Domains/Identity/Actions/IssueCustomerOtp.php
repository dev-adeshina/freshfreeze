<?php

namespace App\Domains\Identity\Actions;

use App\Enums\AccountType;
use App\Models\CustomerOtpCode;
use App\Models\User;
use App\Notifications\CustomerOtpNotification;
use App\Services\WhatsApp\WhatsAppDeliveryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class IssueCustomerOtp
{
    public function __construct(private RecordAuthenticationAudit $recordAuthenticationAudit) {}

    public function handle(string $phone, ?Request $request = null): void
    {
        $developmentOtp = $this->developmentOtp();
        $code = $developmentOtp ?? (string) random_int(100000, 999999);

        CustomerOtpCode::query()
            ->where('phone', $phone)
            ->whereNull('consumed_at')
            ->delete();

        $otp = CustomerOtpCode::query()->create([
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
            $otp->delete();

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

        if ($developmentOtp === null) {
            try {
                $user->notify(new CustomerOtpNotification($code));
            } catch (WhatsAppDeliveryException $exception) {
                $otp->delete();

                Log::warning('WhatsApp OTP delivery failed.', $exception->context());

                $this->recordAuthenticationAudit->handle(
                    event: 'customer.otp.send_failed',
                    user: $user,
                    accountType: AccountType::Customer->value,
                    identifier: $phone,
                    request: $request,
                    metadata: $exception->context(),
                );

                throw $exception;
            }
        }

        $this->recordAuthenticationAudit->handle(
            event: 'customer.otp.requested',
            user: $user,
            accountType: AccountType::Customer->value,
            identifier: $phone,
            request: $request,
            metadata: $developmentOtp !== null ? ['mode' => 'development_fixed_otp'] : [],
        );
    }

    /**
     * A fixed OTP is available only in local development so sign-in works
     * without a live WhatsApp provider. Setting WHATSAPP_DEV_OTP to an empty
     * value in local re-enables normal provider delivery.
     */
    private function developmentOtp(): ?string
    {
        if (! app()->environment('local')) {
            return null;
        }

        $code = config('services.whatsapp.dev_otp');

        return is_string($code) && preg_match('/^\d{6}$/', $code) === 1 ? $code : null;
    }
}
