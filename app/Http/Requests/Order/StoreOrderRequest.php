<?php

namespace App\Http\Requests\Order;

use App\Domains\Order\Enums\PaymentMethodChoice;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isCustomer() && $user->is_active;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'delivery_address_id' => ['required', 'integer', 'min:1'],
            'delivery_zone_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'delivery_zone' => ['sometimes', 'nullable', 'string', 'max:60'],
            'delivery_window' => ['required', 'string', 'max:40'],
            'customer_name' => ['sometimes', 'required', 'string', 'max:120'],
            'customer_phone' => ['sometimes', 'required', 'string', 'max:30'],
            'customer_email' => ['sometimes', 'nullable', 'email', 'max:120'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'payment_method' => ['sometimes', 'nullable', Rule::in(array_column(PaymentMethodChoice::options(), 'value'))],
            'expected_totals_kobo' => ['sometimes', 'array'],
            'expected_totals_kobo.subtotal_kobo' => ['sometimes', 'integer', 'min:0'],
            'expected_totals_kobo.delivery_fee_kobo' => ['sometimes', 'integer', 'min:0'],
            'expected_totals_kobo.total_kobo' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $idempotencyKey = $this->input('idempotency_key');

        if ((! is_string($idempotencyKey) || trim($idempotencyKey) === '') && $this->hasHeader('Idempotency-Key')) {
            $this->merge(['idempotency_key' => trim((string) $this->header('Idempotency-Key'))]);
        }
    }
}
