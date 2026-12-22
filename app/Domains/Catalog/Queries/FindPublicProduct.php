<?php

namespace App\Domains\Catalog\Queries;

use App\Domains\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class FindPublicProduct
{
    public function handle(string $identifier): Product
    {
        return Product::query()
            ->with([
                'category',
                'variations' => fn (Relation $variations) => $variations
                    ->with('price')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id'),
            ])
            ->where('is_published', true)
            ->whereHas('category', fn (Builder $categories) => $categories->where('is_active', true))
            ->where(fn (Builder $products) => $products
                ->where('id', ctype_digit($identifier) ? (int) $identifier : -1)
                ->orWhere('slug', $identifier))
            ->firstOrFail();
    }
}
