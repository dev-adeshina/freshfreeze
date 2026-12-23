<?php

namespace App\Domains\Payment\Enums;

enum PaymentProvider: string
{
    case BankTransfer = 'bank_transfer';
    case Paystack = 'paystack';
    case Flutterwave = 'flutterwave';

    public function label(): string
    {
        return match ($this) {
            self::BankTransfer => 'Bank transfer',
            self::Paystack => 'Paystack',
            self::Flutterwave => 'Flutterwave',
        };
    }
}
