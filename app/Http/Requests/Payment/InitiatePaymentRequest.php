<?php

namespace App\Http\Requests\Payment;

use App\Domains\Payment\Enums\PaymentProvider;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InitiatePaymentRequest extends FormRequest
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
            'idempotency_key' => ['required', 'string', 'max:100'],
            'provider' => ['sometimes', 'nullable', Rule::in([PaymentProvider::BankTransfer->value, PaymentProvider::Paystack->value])],
        ];
    }

    protected function prepareForValidation(): void
    {
        $key = $this->input('idempotency_key');
        if ((! is_string($key) || trim($key) === '') && $this->hasHeader('Idempotency-Key')) {
            $this->merge(['idempotency_key' => trim((string) $this->header('Idempotency-Key'))]);
        }
    }
}
