<?php

namespace App\Domains\Inventory\Enums;

enum InventoryReservationStatus: string
{
    case Active = 'active';
    case Confirmed = 'confirmed';
    case Released = 'released';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Confirmed => 'Confirmed',
            self::Released => 'Released',
            self::Expired => 'Expired',
        };
    }
}
