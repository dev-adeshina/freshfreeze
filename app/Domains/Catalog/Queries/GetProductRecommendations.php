<?php

namespace App\Domains\Catalog\Queries;

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductRecommendation;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Return the active, eligible, published products recommended for a base
 * product, in configured order, capped at the customer-facing placement limit.
 */
class GetProductRecommendations
{
    /** @var int Maximum number of recommendations returned per placement. */
    public const MAX_RESULTS = 4;

    /**
     * @return list<Product>
     */
    public function handle(Product $baseProduct): array
    {
        $recommendations = ProductRecommendation::query()
            ->where('base_product_id', $baseProduct->id)
            ->where('is_active', true)
            ->whereHas('recommendedProduct', function ($query): void {
                $query->where('is_published', true)
                    ->whereHas('category', function ($category): void {
                        $category->where('is_active', true);
                    });
            })
            ->with([
                'recommendedProduct' => function (Relation $query): void {
                    $query->with([
                        'category',
                        'variations' => function (Relation $variations): void {
                            $variations->where('is_active', true)
                                ->orderBy('sort_order')
                                ->orderBy('id')
                                ->with('price');
                        },
                    ]);
                },
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->pluck('recommendedProduct')
            ->filter()
            ->unique('id')
            ->values()
            ->take(self::MAX_RESULTS)
            ->all();

        return $recommendations;
    }
}
