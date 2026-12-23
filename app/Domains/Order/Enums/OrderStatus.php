<?php

namespace App\Domains\Order\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Awaiting payment',
        };
    }
}
