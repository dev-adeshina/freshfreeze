<?php

namespace App\Domains\Pricing\Queries;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Pricing\Models\ProductPrice;
use App\Domains\Pricing\Support\PriceQuote;

/**
 * Resolve the authoritative current price as an immutable quote for cart/order calculations.
 */
class QuoteVariationPrice
{
    public function handle(ProductVariation $variation): ?PriceQuote
    {
        $price = $variation->relationLoaded('price')
            ? $variation->getRelation('price')
            : ProductPrice::query()->where('product_variation_id', $variation->getKey())->first();

        if (! $price instanceof ProductPrice) {
            return null;
        }

        return new PriceQuote(
            productVariationId: $variation->getKey(),
            unitPriceKobo: $price->price_kobo,
            effectiveAt: $price->effective_at,
        );
    }
}
