<?php

namespace App\Domains\Order\Enums;

enum PaymentMethodChoice: string
{
    case Paystack = 'paystack';
    case Flutterwave = 'flutterwave';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Paystack => 'Paystack',
            self::Flutterwave => 'Flutterwave',
            self::BankTransfer => 'Bank transfer',
        };
    }

    /**
     * @return list<array{value:string,label:string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $method): array => ['value' => $method->value, 'label' => $method->label()],
            self::cases(),
        );
    }
}
