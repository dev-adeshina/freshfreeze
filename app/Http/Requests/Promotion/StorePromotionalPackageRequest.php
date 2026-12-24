<?php

namespace App\Http\Requests\Promotion;

use App\Domains\Promotion\Enums\PackageDiscountType;
use App\Domains\Promotion\Enums\PromotionalPackageStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePromotionalPackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user('staff');

        return $actor !== null
            && $actor->isStaff()
            && $actor->is_active
            && $actor->hasPermission('promotions.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(PromotionalPackageStatus::values())],
            'publish_starts_at' => ['nullable', 'date'],
            'publish_ends_at' => ['nullable', 'date'],
            'discount_type' => ['required', Rule::in(PackageDiscountType::values())],
            'discount_value' => ['required', 'numeric'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_variation_id' => ['required', 'integer', 'exists:product_variations,id'],
            'items.*.quantity' => ['required', 'numeric'],
        ];
    }
}
