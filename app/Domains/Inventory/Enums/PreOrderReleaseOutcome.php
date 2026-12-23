<?php

namespace App\Domains\Inventory\Enums;

enum PreOrderReleaseOutcome: string
{
    case Released = 'released';
    case InsufficientStock = 'insufficient_stock';

    public function label(): string
    {
        return match ($this) {
            self::Released => 'Released',
            self::InsufficientStock => 'Insufficient stock',
        };
    }
}
