<?php

namespace App\Domains\Customer\Support;

use Illuminate\Validation\Rule;

class AddressValidation
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:60'],
            'street' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'delivery_zone' => ['required', 'string', Rule::in(DeliveryZones::all())],
            'landmark' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
