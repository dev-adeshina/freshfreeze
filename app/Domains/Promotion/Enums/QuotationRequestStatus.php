<?php

namespace App\Domains\Promotion\Enums;

enum QuotationRequestStatus: string
{
    case Pending = 'pending';
    case Reviewed = 'reviewed';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending review',
            self::Reviewed => 'Reviewed',
            self::Declined => 'Declined',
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
