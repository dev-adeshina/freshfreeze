<?php

namespace App\Domains\Pricing\Actions;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Pricing\Models\ProductPrice;
use App\Domains\Pricing\Models\ProductPriceHistory;
use App\Domains\Pricing\Support\KoboMoney;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Set a variation's current selling price and append an immutable price history record.
 */
class SetVariationPrice
{
    public function handle(
        User $actor,
        ProductVariation $variation,
        int $priceKobo,
        ?CarbonInterface $effectiveAt = null,
    ): ProductPrice {
        KoboMoney::assertValidKobo($priceKobo);
        $effectiveAt ??= now();

        return DB::transaction(function () use ($actor, $variation, $priceKobo, $effectiveAt): ProductPrice {
            $lockedVariation = ProductVariation::query()
                ->whereKey($variation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $current = ProductPrice::query()
                ->where('product_variation_id', $lockedVariation->getKey())
                ->lockForUpdate()
                ->first();

            if ($current !== null
                && $current->price_kobo === $priceKobo
                && $current->effective_at->equalTo($effectiveAt)) {
                return $current;
            }

            $previousPriceKobo = $current?->price_kobo;

            $price = ProductPrice::query()->updateOrCreate(
                ['product_variation_id' => $lockedVariation->getKey()],
                [
                    'price_kobo' => $priceKobo,
                    'effective_at' => $effectiveAt,
                    'updated_by' => $actor->getKey(),
                ],
            );

            ProductPriceHistory::query()->create([
                'product_variation_id' => $lockedVariation->getKey(),
                'previous_price_kobo' => $previousPriceKobo,
                'new_price_kobo' => $priceKobo,
                'effective_at' => $effectiveAt,
                'actor_id' => $actor->getKey(),
            ]);

            return $price->refresh();
        });
    }
}
