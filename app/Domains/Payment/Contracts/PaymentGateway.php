<?php

namespace App\Domains\Payment\Contracts;

use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Support\PaymentInitiation;
use App\Domains\Payment\Support\PaymentVerification;

/**
 * Shared contract for payment providers; Paystack and Flutterwave drivers are added in later units.
 */
interface PaymentGateway
{
    public function provider(): PaymentProvider;

    public function initiate(PaymentTransaction $transaction): PaymentInitiation;

    public function verify(PaymentTransaction $transaction): PaymentVerification;
}
