<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Enums\ProductSaleUnit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Catalog\Support\CatalogSlugs;
use App\Domains\Catalog\Support\DecimalQuantity;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SyncProductVariations
{
    /**
     * Create, update or keep variations for one product inside an active transaction.
     * Variation IDs supplied by the client must already belong to this product.
     *
     * @param  array<int, array<string, mixed>>  $variations
     */
    public function handle(Product $product, array $variations): void
    {
        $seenSlugs = [];

        foreach ($variations as $index => $attributes) {
            Validator::make($attributes, [
                'name' => ['required', 'string', 'max:120'],
                'sale_unit' => ['required', 'string', Rule::in(ProductSaleUnit::values())],
                'min_quantity' => ['required', 'numeric', 'min:0.01', 'max:10000'],
                'max_quantity' => ['nullable', 'numeric', 'min:0.01', 'max:10000'],
                'step_quantity' => ['required', 'numeric', 'min:0.01', 'max:1000'],
                'is_active' => ['sometimes', 'boolean'],
                'sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            ])->validate();

            $slug = Str::slug($attributes['name']);

            if ($slug === '' || isset($seenSlugs[$slug])) {
                throw ValidationException::withMessages([
                    "variations.$index.name" => 'Each variation needs a distinct name.',
                ]);
            }

            $seenSlugs[$slug] = true;

            $minQuantity = DecimalQuantity::normalize($attributes['min_quantity'], "variations.$index.min_quantity");
            $stepQuantity = DecimalQuantity::normalize($attributes['step_quantity'], "variations.$index.step_quantity");
            $maxQuantity = isset($attributes['max_quantity']) && $attributes['max_quantity'] !== null && $attributes['max_quantity'] !== ''
                ? DecimalQuantity::normalize($attributes['max_quantity'], "variations.$index.max_quantity")
                : null;

            if ($maxQuantity !== null && bccomp($maxQuantity, $minQuantity, 2) < 0) {
                throw ValidationException::withMessages([
                    "variations.$index.max_quantity" => 'The maximum quantity must be at least the minimum quantity.',
                ]);
            }

            $variation = null;

            if (isset($attributes['id'])) {
                $variation = $product->variations()->whereKey($attributes['id'])->first();

                if ($variation === null) {
                    throw ValidationException::withMessages([
                        "variations.$index.id" => 'This variation does not belong to the product.',
                    ]);
                }
            }

            $values = [
                'name' => $attributes['name'],
                'slug' => $variation?->slug ?? CatalogSlugs::generate(
                    $attributes['name'],
                    $product->variations()->getQuery(),
                ),
                'sale_unit' => $attributes['sale_unit'],
                'min_quantity' => $minQuantity,
                'max_quantity' => $maxQuantity,
                'step_quantity' => $stepQuantity,
                'is_active' => $attributes['is_active'] ?? true,
                'sort_order' => $attributes['sort_order'] ?? $index,
            ];

            if ($variation instanceof ProductVariation) {
                $variation->update($values);
            } else {
                $product->variations()->create($values);
            }
        }
    }
}
