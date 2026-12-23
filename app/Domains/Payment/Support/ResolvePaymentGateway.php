<?php

namespace App\Domains\Payment\Support;

use App\Domains\Payment\Contracts\PaymentGateway;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Gateways\BankTransferGateway;
use App\Domains\Payment\Gateways\PaystackGateway;
use Illuminate\Validation\ValidationException;

class ResolvePaymentGateway
{
    public function __construct(
        private readonly BankTransferGateway $bankTransferGateway,
        private readonly PaystackGateway $paystackGateway,
    ) {}

    public function handle(PaymentProvider $provider): PaymentGateway
    {
        return match ($provider) {
            PaymentProvider::BankTransfer => $this->bankTransferGateway,
            PaymentProvider::Paystack => $this->paystackGateway,
            default => throw ValidationException::withMessages([
                'provider' => "The {$provider->label()} gateway is not available in this unit.",
            ]),
        };
    }

    public function active(): PaymentGateway
    {
        $configured = config('payments.active_gateway');
        $provider = is_string($configured) ? PaymentProvider::tryFrom($configured) : null;

        return $this->handle($provider ?? PaymentProvider::BankTransfer);
    }
}
