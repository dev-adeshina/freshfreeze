<?php

use App\Domains\Cart\Models\CartItem;
use App\Domains\Catalog\Enums\ProductSaleUnit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Pricing\Models\ProductPrice;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function cartCustomer(): User
{
    return User::factory()->customer()->create();
}

function cartVariation(array $productOverrides = [], array $variationOverrides = []): ProductVariation
{
    $category = ProductCategory::factory()->create(['is_active' => true]);
    $product = Product::factory()->published()->create(array_merge([
        'category_id' => $category->id,
        'is_published' => true,
        'is_pre_order_eligible' => false,
    ], $productOverrides));

    $variation = ProductVariation::factory()->create(array_merge([
        'product_id' => $product->id,
        'sale_unit' => ProductSaleUnit::Kilogram,
        'min_quantity' => '0.50',
        'max_quantity' => '10.00',
        'step_quantity' => '0.50',
        'is_active' => true,
    ], $variationOverrides));

    ProductPrice::query()->create([
        'product_variation_id' => $variation->id,
        'price_kobo' => 650000,
        'effective_at' => now(),
    ]);

    return $variation;
}

function cartStock(ProductVariation $variation, string $quantity): void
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

test('authenticated customer can add update and remove cart items with server calculated totals', function () {
    $customer = cartCustomer();
    $variation = cartVariation();
    cartStock($variation, '10.00');

    $this->actingAs($customer, 'web')
        ->post('/cart/items', [
            'product_variation_id' => $variation->id,
            'quantity' => '1.50',
            'price_kobo' => 1,
            'line_total_kobo' => 1,
            'subtotal_kobo' => 1,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('cart_items', [
        'product_variation_id' => $variation->id,
        'quantity' => '1.50',
    ]);

    $this->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Cart')
            ->where('canManageCart', true)
            ->where('cart.item_count', 1)
            ->where('cart.items.0.quantity', '1.50')
            ->where('cart.items.0.unit_price_kobo', 650000)
            ->where('cart.items.0.line_total_kobo', 975000)
            ->where('cart.subtotal_kobo', 975000)
            ->where('cart.subtotal_formatted', '₦9,750.00')
            ->where('cart.has_issues', false)
            ->where('cart.can_checkout', true));

    $itemId = CartItem::query()->firstOrFail()->id;

    $this->actingAs($customer, 'web')
        ->put('/cart/items/'.$itemId, ['quantity' => '2.00'])
        ->assertRedirect();

    $this->assertDatabaseHas('cart_items', ['id' => $itemId, 'quantity' => '2.00']);

    $this->actingAs($customer, 'web')
        ->delete('/cart/items/'.$itemId)
        ->assertRedirect();

    $this->assertDatabaseMissing('cart_items', ['id' => $itemId]);
});

test('cart is isolated per customer', function () {
    $owner = cartCustomer();
    $other = cartCustomer();
    $variation = cartVariation();
    cartStock($variation, '10.00');

    $this->actingAs($owner, 'web')
        ->post('/cart/items', ['product_variation_id' => $variation->id, 'quantity' => '1.00'])
        ->assertRedirect();

    $itemId = CartItem::query()->firstOrFail()->id;

    $this->actingAs($other, 'web')
        ->put('/cart/items/'.$itemId, ['quantity' => '2.00'])
        ->assertSessionHasErrors('cart_item');

    $this->actingAs($other, 'web')
        ->delete('/cart/items/'.$itemId)
        ->assertRedirect();

    $this->assertDatabaseHas('cart_items', ['id' => $itemId, 'quantity' => '1.00']);

    $this->actingAs($other, 'web')
        ->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.item_count', 0));
});

test('invalid quantity unpublished inactive and missing price are rejected', function () {
    $customer = cartCustomer();
    $variation = cartVariation();
    cartStock($variation, '10.00');

    $this->actingAs($customer, 'web')
        ->post('/cart/items', ['product_variation_id' => $variation->id, 'quantity' => '0.30'])
        ->assertSessionHasErrors('quantity');

    $this->actingAs($customer, 'web')
        ->post('/cart/items', ['product_variation_id' => $variation->id, 'quantity' => '0.75'])
        ->assertSessionHasErrors('quantity');

    $variation->update(['is_active' => false]);

    $this->actingAs($customer, 'web')
        ->post('/cart/items', ['product_variation_id' => $variation->id, 'quantity' => '1.00'])
        ->assertSessionHasErrors('product_variation_id');
});

test('cart distinguishes in stock and approved pre-order items and blocks unavailable items', function () {
    $customer = cartCustomer();

    $inStock = cartVariation();
    cartStock($inStock, '5.00');

    $preOrder = cartVariation(['is_pre_order_eligible' => true]);
    $unavailable = cartVariation(['is_pre_order_eligible' => false]);

    $this->actingAs($customer, 'web')->post('/cart/items', ['product_variation_id' => $inStock->id, 'quantity' => '1.00'])->assertRedirect();
    $this->actingAs($customer, 'web')->post('/cart/items', ['product_variation_id' => $preOrder->id, 'quantity' => '1.00'])->assertRedirect();
    $this->actingAs($customer, 'web')->post('/cart/items', ['product_variation_id' => $unavailable->id, 'quantity' => '1.00'])
        ->assertSessionHasErrors('quantity');

    $this->actingAs($customer, 'web')
        ->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Cart')
            ->where('cart.item_count', 2)
            ->where('cart.items.0.is_pre_order', false)
            ->where('cart.items.0.in_stock', true)
            ->where('cart.items.1.is_pre_order', true)
            ->where('cart.items.1.in_stock', false)
            ->where('cart.has_issues', false)
            ->where('cart.can_checkout', true));
});

test('cart recalculates totals when price changes', function () {
    $customer = cartCustomer();
    $variation = cartVariation();
    cartStock($variation, '10.00');

    $this->actingAs($customer, 'web')
        ->post('/cart/items', ['product_variation_id' => $variation->id, 'quantity' => '2.00'])
        ->assertRedirect();

    $variation->price()->update(['price_kobo' => 700000]);

    $this->actingAs($customer, 'web')
        ->get('/cart')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.items.0.unit_price_kobo', 700000)
            ->where('cart.items.0.line_total_kobo', 1400000)
            ->where('cart.subtotal_kobo', 1400000));
});

test('cart api returns server totals ignores client price and enforces ownership', function () {
    $owner = cartCustomer();
    $other = cartCustomer();
    $variation = cartVariation();
    cartStock($variation, '10.00');

    $ownerToken = $owner->createToken('test', ['customer:access'])->plainTextToken;
    $otherToken = $other->createToken('test', ['customer:access'])->plainTextToken;

    $this->withToken($ownerToken)
        ->postJson('/api/v1/customer/cart/items', [
            'product_variation_id' => $variation->id,
            'quantity' => '2.00',
            'unit_price_kobo' => 1,
            'line_total_kobo' => 1,
        ])
        ->assertCreated()
        ->assertJsonPath('cart.items.0.unit_price_kobo', 650000)
        ->assertJsonPath('cart.items.0.line_total_kobo', 1300000)
        ->assertJsonPath('cart.subtotal_kobo', 1300000);

    $itemId = CartItem::query()->firstOrFail()->id;

    $this->app['auth']->forgetGuards();
    $this->withToken($otherToken)
        ->putJson('/api/v1/customer/cart/items/'.$itemId, ['quantity' => '3.00'])
        ->assertNotFound();

    $this->app['auth']->forgetGuards();
    $this->withToken($otherToken)
        ->getJson('/api/v1/customer/cart')
        ->assertOk()
        ->assertJsonPath('cart.item_count', 0);

    $this->app['auth']->forgetGuards();
    $this->withToken($ownerToken)
        ->postJson('/api/v1/customer/cart/validate')
        ->assertOk()
        ->assertJsonPath('cart.can_checkout', true);
});
