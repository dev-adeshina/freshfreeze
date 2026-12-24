<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRecommendationRequest extends FormRequest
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
        $baseProductId = $this->route('product');

        return [
            'recommended_product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id'),
                Rule::notIn([$baseProductId]),
                Rule::unique('product_recommendations', 'recommended_product_id')->where(fn ($query) => $query->where('base_product_id', $baseProductId)),
            ],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'recommended_product_id.not_in' => 'A product cannot recommend itself.',
            'recommended_product_id.unique' => 'This product is already recommended for the selected product.',
        ];
    }
}
