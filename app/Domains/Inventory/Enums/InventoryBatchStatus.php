<?php

namespace App\Domains\Inventory\Enums;

enum InventoryBatchStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Depleted = 'depleted';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Expired => 'Expired',
            self::Depleted => 'Depleted',
            self::Closed => 'Closed',
        };
    }

    public function isUsable(): bool
    {
        return $this === self::Active;
    }
}
