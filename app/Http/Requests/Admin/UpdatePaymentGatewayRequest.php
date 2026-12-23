<?php

namespace App\Http\Requests\Admin;

use App\Domains\Payment\Enums\PaymentProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentGatewayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'active_gateway' => ['required', 'string', Rule::enum(PaymentProvider::class)],
        ];
    }
}
