<?php

namespace App\Domains\Catalog\Enums;

enum ProductSaleUnit: string
{
    case Kilogram = 'kg';
    case Piece = 'piece';
    case Pack = 'pack';

    public function label(): string
    {
        return match ($this) {
            self::Kilogram => 'Kilogram (kg)',
            self::Piece => 'Piece',
            self::Pack => 'Pack',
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
