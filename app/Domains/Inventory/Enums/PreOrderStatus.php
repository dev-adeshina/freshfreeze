<?php

namespace App\Domains\Inventory\Enums;

enum PreOrderStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case AwaitingStock = 'awaiting_stock';
    case Released = 'released';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Awaiting payment',
            self::AwaitingStock => 'Awaiting stock',
            self::Released => 'Released',
        };
    }
}
