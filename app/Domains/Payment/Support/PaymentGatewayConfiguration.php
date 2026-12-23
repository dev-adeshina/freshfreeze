<?php

namespace App\Domains\Payment\Support;

use App\Domains\Payment\Enums\PaymentProvider;

class PaymentGatewayConfiguration
{
    public function isConfigured(PaymentProvider $provider): bool
    {
        return match ($provider) {
            PaymentProvider::BankTransfer => $this->hasValues([
                config('payments.bank_transfer.account_name'),
                config('payments.bank_transfer.account_number'),
                config('payments.bank_transfer.bank_name'),
            ]) && config('payments.bank_transfer.account_number') !== '0000000000',
            PaymentProvider::Paystack => $this->hasValues([
                config('payments.paystack.secret_key'),
                config('payments.paystack.webhook_secret'),
            ]),
            PaymentProvider::Flutterwave => $this->hasValues([
                config('payments.flutterwave.secret_key'),
                config('payments.flutterwave.webhook_secret'),
            ]),
        };
    }

    /**
     * @param  list<mixed>  $values
     */
    private function hasValues(array $values): bool
    {
        foreach ($values as $value) {
            if (! is_string($value) || trim($value) === '') {
                return false;
            }
        }

        return true;
    }
}
