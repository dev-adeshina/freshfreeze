<?php

namespace App\Http\Requests\Admin\Inventory;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryReceiptRequest extends FormRequest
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
            'product_variation_id' => ['required', 'integer', 'exists:product_variations,id'],
            'supplier_name' => ['required', 'string', 'max:150'],
            'received_at' => ['required', 'date'],
            'quantity_received' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'expires_at' => ['nullable', 'date'],
            'processed_at' => ['nullable', 'date'],
            'frozen_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
