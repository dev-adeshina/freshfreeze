<?php

use App\Domains\Cart\Actions\ResolveCartForCustomer;
use App\Domains\Cart\Models\CartItem;
use App\Domains\Catalog\Enums\ProductSaleUnit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductRecommendation;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Pricing\Models\ProductPrice;
use App\Models\User;
use Illuminate\Support\Carbon;

function recommendationProduct(array $overrides = []): Product
{
    $category = ProductCategory::factory()->create(['is_active' => true]);

    $product = Product::factory()->published()->create(array_merge([
        'category_id' => $category->id,
        'is_published' => true,
        'is_pre_order_eligible' => false,
    ], $overrides));

    ProductVariation::factory()->create(array_merge([
        'product_id' => $product->id,
        'name' => 'Default',
        'sale_unit' => ProductSaleUnit::Kilogram,
        'min_quantity' => '0.50',
        'max_quantity' => '10.00',
        'step_quantity' => '0.50',
        'is_active' => true,
    ]));

    ProductPrice::query()->create([
        'product_variation_id' => $product->variations->first()->id,
        'price_kobo' => 650000,
        'effective_at' => Carbon::now(),
    ]);

    recommendationStock($product->variations->first(), '10.00');

    return $product->refresh();
}

function recommendationStock(ProductVariation $variation, string $quantity): void
{
    $location = InventoryLocation::firstOrCreate(
        ['code' => 'IBADAN-MAIN'],
        ['name' => 'Ibadan Main Warehouse', 'city' => 'Ibadan', 'is_active' => true, 'is_default' => true],
    );

    InventoryBatch::factory()->create([
        'inventory_location_id' => $location->id,
        'product_variation_id' => $variation->id,
        'quantity_received' => $quantity,
        'on_hand_quantity' => $quantity,
        'status' => InventoryBatchStatus::Active,
        'expires_at' => null,
    ]);
}

function recommendationCustomer(): User
{
    return User::factory()->customer()->create();
}

test('product recommendations endpoint returns active eligible published recommendations in order', function () {
    $base = recommendationProduct();

    $recommendedOne = recommendationProduct(['name' => 'Recommended One']);
    $recommendedTwo = recommendationProduct(['name' => 'Recommended Two']);
    $recommendedThree = recommendationProduct(['name' => 'Recommended Three']);

    ProductRecommendation::query()->create([
        'base_product_id' => $base->id,
        'recommended_product_id' => $recommendedThree->id,
        'sort_order' => 3,
        'is_active' => true,
    ]);
    ProductRecommendation::query()->create([
        'base_product_id' => $base->id,
        'recommended_product_id' => $recommendedOne->id,
        'sort_order' => 1,
        'is_active' => true,
    ]);
    ProductRecommendation::query()->create([
        'base_product_id' => $base->id,
        'recommended_product_id' => $recommendedTwo->id,
        'sort_order' => 2,
        'is_active' => true,
    ]);

    $this->getJson('/api/v1/products/'.$base->id.'/recommendations')
        ->assertOk()
        ->assertJsonCount(3, 'recommendations')
        ->assertJsonPath('recommendations.0.id', $recommendedOne->id)
        ->assertJsonPath('recommendations.1.id', $recommendedTwo->id)
        ->assertJsonPath('recommendations.2.id', $recommendedThree->id)
        ->assertJsonPath('recommendations.0.name', 'Recommended One')
        ->assertJsonPath('recommendations.0.variations.0.price.price_kobo', 650000)
        ->assertJsonPath('recommendations.0.lowest_price.price_kobo', 650000)
        ->assertJsonPath('recommendations.0.variations.0.in_stock', true);
});

test('product recommendations endpoint caps results at four', function () {
    $base = recommendationProduct();

    $recommended = [];
    for ($i = 1; $i <= 5; $i++) {
        $recommended[] = recommendationProduct(['name' => 'Recommended '.$i]);
    }

    foreach ($recommended as $index => $product) {
        ProductRecommendation::query()->create([
            'base_product_id' => $base->id,
            'recommended_product_id' => $product->id,
            'sort_order' => $index + 1,
            'is_active' => true,
        ]);
    }

    $this->getJson('/api/v1/products/'.$base->id.'/recommendations')
        ->assertOk()
        ->assertJsonCount(4, 'recommendations');
});

test('product recommendations endpoint excludes inactive recommendations and ineligible products', function () {
    $base = recommendationProduct();

    $active = recommendationProduct(['name' => 'Active Recommendation']);
    $inactiveAssociation = recommendationProduct(['name' => 'Inactive Association']);
    $unpublishedProduct = Product::factory()->create(['name' => 'Unpublished Product']);
    ProductVariation::factory()->create(['product_id' => $unpublishedProduct->id, 'is_active' => true]);

    ProductRecommendation::query()->create([
        'base_product_id' => $base->id,
        'recommended_product_id' => $active->id,
        'sort_order' => 1,
        'is_active' => true,
    ]);
    ProductRecommendation::query()->create([
        'base_product_id' => $base->id,
        'recommended_product_id' => $inactiveAssociation->id,
        'sort_order' => 2,
        'is_active' => false,
    ]);
    ProductRecommendation::query()->create([
        'base_product_id' => $base->id,
        'recommended_product_id' => $unpublishedProduct->id,
        'sort_order' => 3,
        'is_active' => true,
    ]);

    $this->getJson('/api/v1/products/'.$base->id.'/recommendations')
        ->assertOk()
        ->assertJsonCount(1, 'recommendations')
        ->assertJsonPath('recommendations.0.id', $active->id);
});

test('product recommendations endpoint returns 404 for invalid or unpublished base product', function () {
    $this->getJson('/api/v1/products/999999/recommendations')->assertNotFound();

    $unpublished = Product::factory()->create(['name' => 'Unpublished Base']);
    $this->getJson('/api/v1/products/'.$unpublished->id.'/recommendations')->assertNotFound();
});

test('cart recommendations endpoint aggregates cart product recommendations, deduplicates and excludes cart products', function () {
    $customer = recommendationCustomer();
    $token = $customer->createToken('test', ['customer:access'])->plainTextToken;

    $cartProduct = recommendationProduct(['name' => 'Cart Product']);
    $cartVariation = $cartProduct->variations->first();

    $cart = app(ResolveCartForCustomer::class)->handle($customer);
    $cartItem = CartItem::query()->create([
        'cart_id' => $cart->id,
        'product_variation_id' => $cartVariation->id,
        'quantity' => '1.00',
    ]);

    $recommendedOne = recommendationProduct(['name' => 'Recommended from Cart One']);
    $recommendedTwo = recommendationProduct(['name' => 'Recommended from Cart Two']);
    $recommendedThree = recommendationProduct(['name' => 'Recommended from Cart Three']);

    ProductRecommendation::query()->create([
        'base_product_id' => $cartProduct->id,
        'recommended_product_id' => $recommendedOne->id,
        'sort_order' => 1,
        'is_active' => true,
    ]);
    ProductRecommendation::query()->create([
        'base_product_id' => $cartProduct->id,
        'recommended_product_id' => $recommendedTwo->id,
        'sort_order' => 2,
        'is_active' => true,
    ]);
    ProductRecommendation::query()->create([
        'base_product_id' => $cartProduct->id,
        'recommended_product_id' => $recommendedThree->id,
        'sort_order' => 3,
        'is_active' => true,
    ]);

    $this->withToken($token)
        ->getJson('/api/v1/customer/cart/recommendations')
        ->assertOk()
        ->assertJsonCount(3, 'recommendations')
        ->assertJsonMissing([['id' => $cartProduct->id]])
        ->assertJsonPath('recommendations.0.id', $recommendedOne->id)
        ->assertJsonPath('recommendations.1.id', $recommendedTwo->id)
        ->assertJsonPath('recommendations.2.id', $recommendedThree->id);
});

test('cart recommendations endpoint returns empty list for an empty cart', function () {
    $customer = recommendationCustomer();
    $token = $customer->createToken('test', ['customer:access'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/customer/cart/recommendations')
        ->assertOk()
        ->assertJsonCount(0, 'recommendations');
});

test('cart recommendations endpoint requires authentication', function () {
    $this->getJson('/api/v1/customer/cart/recommendations')->assertUnauthorized();
});
