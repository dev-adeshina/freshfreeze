<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductRecommendation;
use Illuminate\Validation\ValidationException;

class CreateProductRecommendation
{
    public function handle(int $baseProductId, int $recommendedProductId, int $sortOrder = 0): ProductRecommendation
    {
        if ($baseProductId === $recommendedProductId) {
            throw ValidationException::withMessages(['recommended_product_id' => 'A product cannot recommend itself.']);
        }
        $base = Product::query()->findOrFail($baseProductId);
        $recommended = Product::query()->findOrFail($recommendedProductId);

        return ProductRecommendation::query()->create([
            'base_product_id' => $base->id,
            'recommended_product_id' => $recommended->id,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ]);
    }
}
