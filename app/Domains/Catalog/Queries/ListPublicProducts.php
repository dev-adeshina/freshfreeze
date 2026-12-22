<?php

namespace App\Domains\Catalog\Queries;

use App\Domains\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class ListPublicProducts
{
    /**
     * @return LengthAwarePaginator<Product>
     */
    public function handle(?string $categorySlug = null, ?string $search = null, int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::query()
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
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id');

        if ($categorySlug !== null && $categorySlug !== '' && $categorySlug !== 'all') {
            $query->whereHas('category', fn (Builder $categories) => $categories->where('slug', $categorySlug));
        }

        if ($search !== null && trim($search) !== '') {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($search)).'%';
            $query->where(fn (Builder $products) => $products
                ->where('name', 'like', $term)
                ->orWhere('description', 'like', $term));
        }

        return $query->paginate(min(max($perPage, 1), 50));
    }
}
