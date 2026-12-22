<?php

namespace App\Domains\Pricing\Queries;

use App\Domains\Catalog\Models\Product;
use App\Domains\Pricing\Models\ProductPriceHistory;
use Illuminate\Database\Eloquent\Collection;

class ListProductPriceHistory
{
    /**
     * @return Collection<int, ProductPriceHistory>
     */
    public function handle(Product $product, int $limit = 100): Collection
    {
        return ProductPriceHistory::query()
            ->with(['variation:id,product_id,name,slug,sale_unit', 'actor:id,name'])
            ->whereHas('variation', fn ($variations) => $variations->where('product_id', $product->getKey()))
            ->latest('effective_at')
            ->latest('id')
            ->limit(min(max($limit, 1), 200))
            ->get();
    }
}
