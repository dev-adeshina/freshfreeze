<?php

namespace App\Domains\Delivery\Queries;

use App\Domains\Delivery\Models\DeliveryZone;
use Illuminate\Validation\ValidationException;

class CalculateDeliveryFee
{
    /**
     * @return array{id:int,name:string,fee_kobo:int,delivery_windows:list<string>}
     */
    public function handle(int|string|null $zoneId = null, ?string $zoneName = null): array
    {
        $zone = null;

        if ($zoneId !== null && $zoneId !== '') {
            $zone = DeliveryZone::query()->active()->find($zoneId);
        }

        if ($zone === null && is_string($zoneName) && trim($zoneName) !== '') {
            $zone = DeliveryZone::query()->active()->where('name', trim($zoneName))->first();
        }

        if ($zone === null) {
            throw ValidationException::withMessages([
                'delivery_zone' => 'Select a valid active delivery zone.',
            ]);
        }

        return [
            'id' => $zone->id,
            'name' => $zone->name,
            'fee_kobo' => (int) $zone->fee_kobo,
            'delivery_windows' => array_values($zone->delivery_windows ?? []),
        ];
    }
}
