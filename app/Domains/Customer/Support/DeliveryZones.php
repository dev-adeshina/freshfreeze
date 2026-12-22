<?php

namespace App\Domains\Customer\Support;

class DeliveryZones
{
    public const ZONES = [
        'Bodija',
        'Akobo',
        'Ring Road',
        'Mokola',
        'Dugbe',
        'Oluyole',
        'Challenge',
        'Jericho',
    ];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return self::ZONES;
    }
}
