<?php

namespace App\Http\Requests\Admin\Inventory;

use App\Domains\Inventory\Enums\InventoryMovementType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryAdjustmentRequest extends FormRequest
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
            'type' => ['required', 'string', Rule::in([
                InventoryMovementType::AdjustmentIncrease->value,
                InventoryMovementType::AdjustmentDecrease->value,
                InventoryMovementType::Damaged->value,
                InventoryMovementType::Expired->value,
            ])],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
