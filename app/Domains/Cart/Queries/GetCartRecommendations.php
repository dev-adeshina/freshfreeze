<?php

namespace App\Domains\Cart\Queries;

use App\Domains\Cart\Actions\ResolveCartForCustomer;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Queries\GetProductRecommendations;
use App\Models\User;

/**
 * Aggregate product recommendations derived from the customer's current cart.
 *
 * Recommendations are gathered from every product represented in the cart,
 * de-duplicated, products already in the cart are excluded, and the result is
 * capped at the customer-facing placement limit.
 */
class GetCartRecommendations
{
    /** @var int Maximum number of recommendations returned per placement. */
    public const MAX_RESULTS = GetProductRecommendations::MAX_RESULTS;

    /**
     * @return list<Product>
     */
    public function handle(User $customer): array
    {
        $cart = $this->resolveCartForCustomer->handle($customer);
        $cart->load(['items.variation.product']);

        $cartProductIds = $cart->items
            ->pluck('variation.product_id')
            ->filter()
            ->unique()
            ->all();

        $recommended = [];
        $seen = [];

        foreach ($cartProductIds as $productId) {
            $product = Product::find($productId);
            if (! $product instanceof Product) {
                continue;
            }

            foreach ($this->getProductRecommendations->handle($product) as $recommendedProduct) {
                $id = $recommendedProduct->id;
                if (in_array($id, $cartProductIds, true) || isset($seen[$id])) {
                    continue;
                }

                $seen[$id] = true;
                $recommended[] = $recommendedProduct;
            }
        }

        return array_slice($recommended, 0, self::MAX_RESULTS);
    }

    public function __construct(
        private readonly ResolveCartForCustomer $resolveCartForCustomer,
        private readonly GetProductRecommendations $getProductRecommendations,
    ) {}
}
