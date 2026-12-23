<?php

namespace App\Http\Requests\Admin;

use App\Domains\Delivery\Support\DeliveryZoneWindows;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDeliveryZoneRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('delivery_zones', 'name')],
            'fee' => ['required', 'string', 'max:20'],
            'delivery_windows' => ['required', 'array', 'min:1'],
            'delivery_windows.*' => ['string', Rule::in(DeliveryZoneWindows::allowed())],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
