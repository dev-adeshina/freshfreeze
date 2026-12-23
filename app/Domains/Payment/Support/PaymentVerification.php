<?php

namespace App\Domains\Payment\Support;

use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use Carbon\CarbonInterface;

/**
 * Gateway-agnostic server-side/provider verification outcome.
 * Client assertions never produce a Success outcome.
 */
final readonly class PaymentVerification
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public PaymentProvider $provider,
        public string $providerReference,
        public PaymentStatus $status,
        public ?CarbonInterface $verifiedAt = null,
        public ?string $failureReason = null,
        public array $metadata = [],
    ) {}
}
