<?php

namespace App\Domains\Catalog\Enums;

enum ProductStorageCondition: string
{
    case Frozen = 'frozen';
    case Chilled = 'chilled';

    public function label(): string
    {
        return match ($this) {
            self::Frozen => 'Frozen storage',
            self::Chilled => 'Chilled storage',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
