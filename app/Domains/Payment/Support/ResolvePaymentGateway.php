<?php

namespace App\Domains\Payment\Support;

use App\Domains\Payment\Contracts\PaymentGateway;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Gateways\BankTransferGateway;
use App\Domains\Payment\Gateways\FlutterwaveGateway;
use App\Domains\Payment\Gateways\PaystackGateway;
use App\Domains\Payment\Models\PaymentGatewaySetting;

class ResolvePaymentGateway
{
    public function __construct(
        private readonly BankTransferGateway $bankTransferGateway,
        private readonly PaystackGateway $paystackGateway,
        private readonly FlutterwaveGateway $flutterwaveGateway,
    ) {}

    public function handle(PaymentProvider $provider): PaymentGateway
    {
        return match ($provider) {
            PaymentProvider::BankTransfer => $this->bankTransferGateway,
            PaymentProvider::Paystack => $this->paystackGateway,
            PaymentProvider::Flutterwave => $this->flutterwaveGateway,
        };
    }

    public function active(): PaymentGateway
    {
        $configured = PaymentGatewaySetting::query()->value('active_gateway') ?? config('payments.active_gateway');
        $provider = is_string($configured) ? PaymentProvider::tryFrom($configured) : null;

        return $this->handle($provider ?? PaymentProvider::BankTransfer);
    }
}
