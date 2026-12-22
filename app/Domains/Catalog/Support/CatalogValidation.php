<?php

namespace App\Domains\Catalog\Support;

use App\Domains\Catalog\Enums\ProductSaleUnit;
use App\Domains\Catalog\Enums\ProductStorageCondition;
use Illuminate\Validation\Rule;

class CatalogValidation
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function categoryRules(?int $categoryId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('product_categories', 'name')->ignore($categoryId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function productRules(?int $productId = null): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('product_categories', 'id')],
            'name' => ['required', 'string', 'max:150', Rule::unique('products', 'name')->ignore($productId)],
            'description' => ['nullable', 'string', 'max:5000'],
            'storage_condition' => ['required', 'string', Rule::in(ProductStorageCondition::values())],
            'is_published' => ['sometimes', 'boolean'],
            'is_pre_order_eligible' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            ...MediaReference::rules(),
            'variations' => ['sometimes', 'array', 'max:30'],
            'variations.*.id' => ['sometimes', 'integer', Rule::exists('product_variations', 'id')],
            'variations.*.name' => ['required', 'string', 'max:120'],
            'variations.*.sale_unit' => ['required', 'string', Rule::in(ProductSaleUnit::values())],
            'variations.*.min_quantity' => ['required', 'numeric', 'min:0.01', 'max:10000'],
            'variations.*.max_quantity' => ['nullable', 'numeric', 'min:0.01', 'max:10000', 'gte:variations.*.min_quantity'],
            'variations.*.step_quantity' => ['required', 'numeric', 'min:0.01', 'max:1000'],
            'variations.*.is_active' => ['sometimes', 'boolean'],
            'variations.*.sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
