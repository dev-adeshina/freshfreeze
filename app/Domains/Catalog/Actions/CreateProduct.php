<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Support\CatalogSlugs;
use App\Domains\Catalog\Support\CatalogValidation;
use App\Domains\Catalog\Support\MediaReference;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateProduct
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(
        User $actor,
        array $attributes,
        SyncProductVariations $syncProductVariations,
        RecordCatalogAudit $recordCatalogAudit,
    ): Product {
        Validator::make($attributes, CatalogValidation::productRules())->validate();

        $media = MediaReference::normalize($attributes);

        return DB::transaction(function () use ($actor, $attributes, $media, $syncProductVariations, $recordCatalogAudit): Product {
            $product = Product::query()->create([
                'category_id' => $attributes['category_id'],
                'name' => $attributes['name'],
                'slug' => CatalogSlugs::generate($attributes['name'], Product::query()),
                'description' => $attributes['description'] ?? null,
                'storage_condition' => $attributes['storage_condition'],
                'is_published' => $attributes['is_published'] ?? false,
                'is_pre_order_eligible' => $attributes['is_pre_order_eligible'] ?? false,
                'image_disk' => $media['image_disk'],
                'image_path' => $media['image_path'],
                'sort_order' => $attributes['sort_order'] ?? 0,
            ]);

            $variations = $attributes['variations'] ?? [];

            if ($variations !== []) {
                $syncProductVariations->handle($product, $variations);
            }

            $recordCatalogAudit->handle($actor, 'catalog.product.created', $product, [
                'is_published' => $product->is_published,
                'variation_count' => count($variations),
            ]);

            return $product->load('category', 'variations');
        });
    }
}
