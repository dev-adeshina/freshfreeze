<?php

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductRecommendation;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Order\Models\OrderItem;
use App\Domains\Pricing\Models\ProductPrice;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;

/**
 * Unit 046 verification: cross-contract invariants for recommendations.
 * Proves recommendation changes do not alter purchasability, product
 * deletion protection holds, and order/cart snapshots are unaffected.
 * (Mobile/NativePHP evidence is out of scope for this monolith-only run.)
 */
function verProduct(array $overrides = []): Product
{
    $category = ProductCategory::factory()->create(['is_active' => true]);

    $product = Product::factory()->published()->create(array_merge([
        'category_id' => $category->id,
        'is_published' => true,
        'is_pre_order_eligible' => false,
    ], $overrides));

    $variation = ProductVariation::factory()->create(array_merge([
        'product_id' => $product->id,
        'name' => 'Default',
        'sale_unit' => 'kg',
        'min_quantity' => '0.50',
        'max_quantity' => '10.00',
        'step_quantity' => '0.50',
        'is_active' => true,
    ]));

    ProductPrice::query()->create([
        'product_variation_id' => $variation->id,
        'price_kobo' => 650000,
        'effective_at' => Carbon::now(),
    ]);

    $location = InventoryLocation::firstOrCreate(
        ['code' => 'IBADAN-MAIN'],
        ['name' => 'Ibadan Main Warehouse', 'city' => 'Ibadan', 'is_active' => true, 'is_default' => true],
    );
    InventoryBatch::factory()->create([
        'inventory_location_id' => $location->id,
        'product_variation_id' => $variation->id,
        'quantity_received' => '10.00',
        'on_hand_quantity' => '10.00',
        'status' => InventoryBatchStatus::Active,
        'expires_at' => null,
    ]);

    return $product->refresh();
}

function verLink(int $baseId, int $recommendedId, int $sortOrder = 1, bool $active = true): void
{
    ProductRecommendation::query()->create([
        'base_product_id' => $baseId,
        'recommended_product_id' => $recommendedId,
        'sort_order' => $sortOrder,
        'is_active' => $active,
    ]);
}

function verCartToken(): string
{
    return User::factory()->customer()->create()->createToken('test', ['customer:access'])->plainTextToken;
}

test('a product referenced by a recommendation cannot be deleted (deletion protection)', function () {
    $base = verProduct();
    $recommended = verProduct();
    verLink($base->id, $recommended->id);

    expect(fn () => $recommended->delete())->toThrow(QueryException::class);
    expect(fn () => $base->delete())->toThrow(QueryException::class);

    expect($recommended->fresh())->not->toBeNull();
    expect($base->fresh())->not->toBeNull();
});

test('creating and activating a recommendation never auto-adds products to the cart', function () {
    $customer = User::factory()->customer()->create();
    $token = $customer->createToken('test', ['customer:access'])->plainTextToken;

    $base = verProduct();
    $recommended = verProduct();
    verLink($base->id, $recommended->id);

    $this->withToken($token)
        ->getJson('/api/v1/customer/cart')
        ->assertOk()
        ->assertJsonPath('cart.item_count', 0);
});

test('a product with an active recommendation remains purchasable', function () {
    $customer = User::factory()->customer()->create();
    $token = $customer->createToken('test', ['customer:access'])->plainTextToken;

    $base = verProduct();
    $recommended = verProduct();
    verLink($base->id, $recommended->id);

    $this->withToken($token)
        ->postJson('/api/v1/customer/cart/items', [
            'product_variation_id' => $recommended->variations->first()->id,
            'quantity' => '1.00',
        ])
        ->assertCreated();

    $this->withToken($token)
        ->getJson('/api/v1/customer/cart')
        ->assertOk()
        ->assertJsonPath('cart.item_count', 1)
        ->assertJsonPath('cart.items.0.product_variation_id', $recommended->variations->first()->id);
});

test('removing or deactivating a recommendation does not change purchasability or price/availability', function () {
    $customer = User::factory()->customer()->create();
    $token = $customer->createToken('test', ['customer:access'])->plainTextToken;

    $base = verProduct();
    $recommended = verProduct();
    verLink($base->id, $recommended->id);

    $before = [
        'price_kobo' => $recommended->lowest_price['price_kobo'] ?? null,
        'in_stock' => $recommended->variations->first()->in_stock,
    ];

    // Deactivate the recommendation.
    ProductRecommendation::where('base_product_id', $base->id)
        ->where('recommended_product_id', $recommended->id)
        ->update(['is_active' => false]);

    // The recommended product is still purchasable and unchanged.
    $this->withToken($token)
        ->postJson('/api/v1/customer/cart/items', [
            'product_variation_id' => $recommended->variations->first()->id,
            'quantity' => '1.00',
        ])
        ->assertCreated();

    $after = $recommended->fresh();
    expect($after->lowest_price['price_kobo'] ?? null)->toBe($before['price_kobo']);
    expect($after->variations->first()->in_stock)->toBe($before['in_stock']);
});

test('order item snapshots and order totals are unaffected by recommendation changes', function () {
    $item = OrderItem::factory()->create([
        'product_name' => 'Beef Sirloin',
        'unit_price_kobo' => 650000,
        'line_total_kobo' => 650000,
    ]);

    $snapshotBefore = [
        'product_name' => $item->product_name,
        'unit_price_kobo' => $item->unit_price_kobo,
        'line_total_kobo' => $item->line_total_kobo,
    ];

    $ordered = Product::findOrFail($item->product_id);
    $other = verProduct();

    // Add and then remove a recommendation touching the ordered product.
    verLink($ordered->id, $other->id, 1);
    verLink($ordered->id, $other->id, 2, false);
    ProductRecommendation::where('base_product_id', $ordered->id)->delete();

    $item->refresh();
    expect($item->only(['product_name', 'unit_price_kobo', 'line_total_kobo']))->toBe($snapshotBefore);
    expect($item->order->total_kobo)->toBe(800000);
});

test('recommendation retrieval returns empty (not an error) when nothing is eligible', function () {
    $base = verProduct();
    $unpublished = verProduct(['is_published' => false]);
    verLink($base->id, $unpublished->id, 1, true);

    $this->getJson('/api/v1/products/'.$base->id.'/recommendations')
        ->assertOk()
        ->assertJsonCount(0, 'recommendations');
});

test('cart recommendation API returns 200 with empty list for an empty cart', function () {
    $token = verCartToken();

    $this->withToken($token)
        ->getJson('/api/v1/customer/cart/recommendations')
        ->assertOk()
        ->assertJsonCount(0, 'recommendations');
});
