<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Support\CatalogValidation;
use App\Domains\Catalog\Support\MediaReference;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class UpdateProduct
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(
        User $actor,
        Product $product,
        array $attributes,
        SyncProductVariations $syncProductVariations,
        RecordCatalogAudit $recordCatalogAudit,
    ): Product {
        Validator::make($attributes, CatalogValidation::productRules($product->id))->validate();

        $media = MediaReference::normalize($attributes);

        return DB::transaction(function () use ($actor, $product, $attributes, $media, $syncProductVariations, $recordCatalogAudit): Product {
            $previous = $product->only([
                'category_id',
                'name',
                'description',
                'storage_condition',
                'is_published',
                'is_pre_order_eligible',
                'image_disk',
                'image_path',
                'sort_order',
            ]);

            $product->update([
                'category_id' => $attributes['category_id'],
                'name' => $attributes['name'],
                'description' => $attributes['description'] ?? null,
                'storage_condition' => $attributes['storage_condition'],
                'is_published' => $attributes['is_published'] ?? $product->is_published,
                'is_pre_order_eligible' => $attributes['is_pre_order_eligible'] ?? $product->is_pre_order_eligible,
                'image_disk' => $media['image_disk'],
                'image_path' => $media['image_path'],
                'sort_order' => $attributes['sort_order'] ?? $product->sort_order,
            ]);

            $variations = $attributes['variations'] ?? null;

            if (is_array($variations) && $variations !== []) {
                $syncProductVariations->handle($product, $variations);
            }

            $recordCatalogAudit->handle($actor, 'catalog.product.updated', $product, ['previous' => $previous]);

            return $product->load('category', 'variations');
        });
    }
}
