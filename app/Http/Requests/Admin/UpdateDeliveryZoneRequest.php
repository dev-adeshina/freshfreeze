<?php

namespace App\Http\Requests\Admin;

use App\Domains\Delivery\Models\DeliveryZone;
use App\Domains\Delivery\Support\DeliveryZoneWindows;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeliveryZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $zone = $this->route('deliveryZone');
        $zoneId = $zone instanceof DeliveryZone ? $zone->id : $zone;

        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('delivery_zones', 'name')->ignore($zoneId)],
            'fee' => ['required', 'string', 'max:20'],
            'delivery_windows' => ['required', 'array', 'min:1'],
            'delivery_windows.*' => ['string', Rule::in(DeliveryZoneWindows::allowed())],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
