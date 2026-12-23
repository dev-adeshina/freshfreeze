<?php

namespace App\Domains\Payment\Support;

use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;

/**
 * Gateway-agnostic result of initiating a payment attempt.
 */
final readonly class PaymentInitiation
{
    /**
     * @param  array<string, mixed>  $instructions
     */
    public function __construct(
        public PaymentProvider $provider,
        public string $providerReference,
        public PaymentStatus $status,
        public array $instructions = [],
        public ?string $redirectUrl = null,
    ) {}
}
