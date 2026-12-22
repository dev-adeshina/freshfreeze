<?php

namespace App\Domains\Customer\Support;

class AddressAttributes
{
    /**
     * Normalize validated address input into persistence-ready attributes.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, string|null>
     */
    public static function normalize(array $attributes): array
    {
        $landmark = isset($attributes['landmark']) && is_string($attributes['landmark'])
            ? trim($attributes['landmark'])
            : null;

        $notes = isset($attributes['notes']) && is_string($attributes['notes'])
            ? trim($attributes['notes'])
            : null;

        return [
            'label' => trim((string) $attributes['label']),
            'street' => trim((string) $attributes['street']),
            'city' => trim((string) $attributes['city']),
            'state' => trim((string) $attributes['state']),
            'delivery_zone' => trim((string) $attributes['delivery_zone']),
            'landmark' => $landmark === '' ? null : $landmark,
            'notes' => $notes === '' ? null : $notes,
        ];
    }
}
