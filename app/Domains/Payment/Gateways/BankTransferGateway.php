<?php

namespace App\Domains\Payment\Gateways;

use App\Domains\Payment\Contracts\PaymentGateway;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Support\BankTransferInstructions;
use App\Domains\Payment\Support\PaymentInitiation;
use App\Domains\Payment\Support\PaymentVerification;

/**
 * Bank transfer is initiated with instructions and verified by authorized staff.
 * Automatic bank verification remains deferred until a provider is selected.
 */
class BankTransferGateway implements PaymentGateway
{
    public function __construct(private readonly BankTransferInstructions $bankTransferInstructions) {}

    public function provider(): PaymentProvider
    {
        return PaymentProvider::BankTransfer;
    }

    public function initiate(PaymentTransaction $transaction): PaymentInitiation
    {
        return new PaymentInitiation(
            provider: $this->provider(),
            providerReference: (string) $transaction->provider_reference,
            status: PaymentStatus::Pending,
            instructions: $this->bankTransferInstructions->build(
                (string) $transaction->provider_reference,
                (int) $transaction->amount_kobo,
            ),
        );
    }

    public function verify(PaymentTransaction $transaction): PaymentVerification
    {
        return new PaymentVerification(
            provider: $this->provider(),
            providerReference: (string) $transaction->provider_reference,
            status: PaymentStatus::Pending,
        );
    }
}
