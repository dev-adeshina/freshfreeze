<?php

namespace App\Http\Requests\Promotion;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreQuotationRequestRequest extends FormRequest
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
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'request_details' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }
}
