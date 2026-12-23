<?php

namespace App\Domains\Delivery\Support;

class DeliveryZoneWindows
{
    /**
     * Approved placeholder delivery windows until business confirms exact options.
     *
     * @var list<string>
     */
    public const DEFAULTS = [
        'ASAP',
        'Evening',
        'Tomorrow Morning',
    ];

    /**
     * @return list<string>
     */
    public static function allowed(): array
    {
        return self::DEFAULTS;
    }

    /**
     * @return list<string>
     */
    public static function normalize(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $allowed = array_flip(self::allowed());
        $windows = [];

        foreach ($value as $window) {
            if (! is_string($window)) {
                continue;
            }

            $window = trim($window);
            if ($window !== '' && isset($allowed[$window]) && ! in_array($window, $windows, true)) {
                $windows[] = $window;
            }
        }

        return $windows;
    }
}
