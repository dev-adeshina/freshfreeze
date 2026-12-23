<?php

namespace App\Domains\Payment\Actions;

use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Models\PaymentGatewaySetting;
use App\Domains\Payment\Models\PaymentGatewaySettingAudit;
use App\Domains\Payment\Support\PaymentGatewayConfiguration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SelectActivePaymentGateway
{
    public function __construct(private readonly PaymentGatewayConfiguration $configuration) {}

    public function handle(User $actor, PaymentProvider $provider): PaymentGatewaySetting
    {
        if (! $actor->isStaff() || ! $actor->is_active || ! $actor->hasPermission('payments.manage-gateways')) {
            abort(403, 'This action is unauthorized.');
        }

        if (! $this->configuration->isConfigured($provider)) {
            throw ValidationException::withMessages([
                'active_gateway' => $provider->label().' is not fully configured.',
            ]);
        }

        return DB::transaction(function () use ($actor, $provider): PaymentGatewaySetting {
            $setting = PaymentGatewaySetting::query()->lockForUpdate()->first();

            if ($setting === null) {
                $setting = new PaymentGatewaySetting;
            }

            $previousGateway = $setting->active_gateway;
            $setting->forceFill([
                'active_gateway' => $provider->value,
                'updated_by' => $actor->id,
            ])->save();

            PaymentGatewaySettingAudit::query()->create([
                'actor_id' => $actor->id,
                'from_gateway' => $previousGateway,
                'to_gateway' => $provider->value,
            ]);

            return $setting;
        });
    }
}
