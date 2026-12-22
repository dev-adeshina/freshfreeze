<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Support\CatalogSlugs;
use App\Domains\Catalog\Support\CatalogValidation;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

class CreateProductCategory
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, array $attributes, RecordCatalogAudit $recordCatalogAudit): ProductCategory
    {
        Validator::make($attributes, CatalogValidation::categoryRules())->validate();

        $category = ProductCategory::query()->create([
            'name' => $attributes['name'],
            'slug' => CatalogSlugs::generate($attributes['name'], ProductCategory::query()),
            'description' => $attributes['description'] ?? null,
            'is_active' => $attributes['is_active'] ?? true,
            'sort_order' => $attributes['sort_order'] ?? 0,
        ]);

        $recordCatalogAudit->handle($actor, 'catalog.category.created', $category);

        return $category;
    }
}
