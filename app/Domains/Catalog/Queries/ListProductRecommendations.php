<?php

namespace App\Domains\Catalog\Queries;

use App\Domains\Catalog\Models\ProductRecommendation;
use Illuminate\Support\Collection;

class ListProductRecommendations
{
    public function handle(int $baseProductId, bool $activeOnly = true): Collection
    {
        $query = ProductRecommendation::query()->where('base_product_id', $baseProductId);
        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->orderBy('sort_order')->orderBy('id')->with('recommendedProduct')->get();
    }
}
