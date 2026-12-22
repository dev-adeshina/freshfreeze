<?php

namespace App\Domains\Catalog\Queries;

use App\Domains\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ListAdminProducts
{
    /**
     * @return LengthAwarePaginator<Product>
     */
    public function handle(?string $search = null, ?string $status = null, int $perPage = 20): LengthAwarePaginator
    {
        $query = Product::query()
            ->with(['category', 'variations.price'])
            ->withCount('variations')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if ($search !== null && trim($search) !== '') {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($search)).'%';
            $query->where(fn (Builder $products) => $products
                ->where('name', 'like', $term)
                ->orWhere('slug', 'like', $term));
        }

        if ($status === 'published') {
            $query->where('is_published', true);
        } elseif ($status === 'unpublished') {
            $query->where('is_published', false);
        }

        return $query->paginate(min(max($perPage, 1), 50));
    }
}
