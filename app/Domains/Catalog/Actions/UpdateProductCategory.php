<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Support\CatalogValidation;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

class UpdateProductCategory
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(
        User $actor,
        ProductCategory $category,
        array $attributes,
        RecordCatalogAudit $recordCatalogAudit,
    ): ProductCategory {
        Validator::make($attributes, CatalogValidation::categoryRules($category->id))->validate();

        $previous = $category->only(['name', 'description', 'is_active', 'sort_order']);

        $category->update([
            'name' => $attributes['name'],
            'description' => $attributes['description'] ?? null,
            'is_active' => $attributes['is_active'] ?? $category->is_active,
            'sort_order' => $attributes['sort_order'] ?? $category->sort_order,
        ]);

        $recordCatalogAudit->handle($actor, 'catalog.category.updated', $category, ['previous' => $previous]);

        return $category->refresh();
    }
}
