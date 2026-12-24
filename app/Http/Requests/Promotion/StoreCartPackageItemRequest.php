<?php

namespace App\Http\Requests\Promotion;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCartPackageItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->user();

        return $customer !== null && $customer->isCustomer() && $customer->is_active;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'package_id' => ['required', 'integer', 'exists:promotional_packages,id'],
            'package_quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
