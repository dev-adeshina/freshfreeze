<?php

namespace App\Domains\Catalog\Queries;

use App\Domains\Catalog\Models\ProductCategory;
use Illuminate\Database\Eloquent\Collection;

class ListProductCategories
{
    /**
     * @return Collection<int, ProductCategory>
     */
    public function handle(bool $onlyActive = false): Collection
    {
        return ProductCategory::query()
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->withCount(['products as published_products_count' => fn ($query) => $query->where('is_published', true)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }
}
