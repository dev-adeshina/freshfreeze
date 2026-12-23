<?php

namespace App\Domains\Payment\Actions;

use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Models\User;

class VerifyFlutterwavePayment
{
    public function __construct(private readonly VerifyProviderPayment $verifyProviderPayment) {}

    /**
     * Server-side Flutterwave verification (callback/webhook/manual retry). Idempotent.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function handle(PaymentTransaction $transaction, ?User $actor = null, array $metadata = []): PaymentTransaction
    {
        return $this->verifyProviderPayment->handle($transaction, PaymentProvider::Flutterwave, $actor, $metadata);
    }
}
