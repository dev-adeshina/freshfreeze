<?php

namespace App\Domains\Customer\Support;

use App\Domains\Delivery\Models\DeliveryZone;

class DeliveryZones
{
    /**
     * Fallback zones used only when no delivery zones are configured yet.
     *
     * @var list<string>
     */
    public const DEFAULTS = [
        'Bodija',
        'Mokola',
        'Ring Road',
        'Challenge',
        'Oluyole',
        'Akobo',
        'Moniya',
        'Ojoo',
    ];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        $names = DeliveryZone::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name')
            ->filter(fn ($name): bool => is_string($name) && trim($name) !== '')
            ->values()
            ->all();

        return $names !== [] ? $names : self::DEFAULTS;
    }

    /**
     * @return list<array{id:int,name:string,fee_kobo:int,delivery_windows:list<string>,is_active:bool,sort_order:int}>
     */
    public static function options(): array
    {
        $zones = DeliveryZone::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'fee_kobo', 'delivery_windows', 'is_active', 'sort_order']);

        if ($zones->isEmpty()) {
            return collect(self::DEFAULTS)
                ->values()
                ->map(fn (string $name, int $index): array => [
                    'id' => 0,
                    'name' => $name,
                    'fee_kobo' => 0,
                    'delivery_windows' => ['ASAP', 'Evening', 'Tomorrow Morning'],
                    'is_active' => true,
                    'sort_order' => $index,
                ])
                ->all();
        }

        return $zones->map(fn (DeliveryZone $zone): array => [
            'id' => $zone->id,
            'name' => $zone->name,
            'fee_kobo' => (int) $zone->fee_kobo,
            'delivery_windows' => array_values($zone->delivery_windows ?? []),
            'is_active' => (bool) $zone->is_active,
            'sort_order' => (int) $zone->sort_order,
        ])->all();
    }
}
