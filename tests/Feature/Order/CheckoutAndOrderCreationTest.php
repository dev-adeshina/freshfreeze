<?php

use App\Domains\Cart\Models\CartItem;
use App\Domains\Catalog\Enums\ProductSaleUnit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Customer\Models\CustomerAddress;
use App\Domains\Delivery\Models\DeliveryZone;
use App\Domains\Inventory\Actions\ReleasePreOrder;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Inventory\Queries\ListOutstandingPreOrders;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Domains\Order\Models\OrderStatusHistory;
use App\Domains\Pricing\Models\ProductPrice;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function checkoutCustomer(): User
{
    return User::factory()->customer()->create(['name' => 'Amina Ogunleye']);
}

function checkoutVariation(array $productOverrides = [], array $variationOverrides = []): ProductVariation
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
        'max_quantity' => '20.00',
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

function checkoutStock(ProductVariation $variation, string $quantity): InventoryBatch
{
    $location = InventoryLocation::firstOrCreate(
        ['code' => 'IBADAN-MAIN'],
        ['name' => 'Ibadan Main Warehouse', 'city' => 'Ibadan', 'is_active' => true, 'is_default' => true],
    );

    return InventoryBatch::factory()->create([
        'inventory_location_id' => $location->id,
        'product_variation_id' => $variation->id,
        'quantity_received' => $quantity,
        'on_hand_quantity' => $quantity,
        'status' => InventoryBatchStatus::Active,
        'expires_at' => null,
    ]);
}

function checkoutAddress(User $customer, string $zone = 'Bodija'): CustomerAddress
{
    return $customer->addresses()->create([
        'label' => 'Home',
        'street' => '12 Awolowo Avenue',
        'city' => 'Ibadan',
        'state' => 'Oyo',
        'delivery_zone' => $zone,
        'is_default' => true,
    ]);
}

function checkoutPayload(CustomerAddress $address, string $key = 'checkout-key-1'): array
{
    return [
        'delivery_address_id' => $address->id,
        'delivery_zone' => $address->delivery_zone,
        'delivery_window' => 'ASAP',
        'idempotency_key' => $key,
        'expected_totals_kobo' => [
            'subtotal_kobo' => 1300000,
            'delivery_fee_kobo' => 150000,
            'total_kobo' => 1450000,
        ],
    ];
}

test('ordinary web checkout persists pending-payment order with immutable item and fee snapshots', function () {
    $customer = checkoutCustomer();
    $address = checkoutAddress($customer);
    $variation = checkoutVariation();
    checkoutStock($variation, '10.00');

    $this->actingAs($customer, 'web')
        ->post('/cart/items', ['product_variation_id' => $variation->id, 'quantity' => '2.00'])
        ->assertRedirect();

    $this->actingAs($customer, 'web')
        ->from('/checkout')->post('/checkout', checkoutPayload($address))
        ->assertRedirect();

    $order = Order::query()->firstOrFail();
    $initialStatus = OrderStatusHistory::query()->where('order_id', $order->id)->firstOrFail();
    expect($initialStatus->from_status)->toBeNull()
        ->and($initialStatus->to_status)->toBe(OrderStatus::PendingPayment)
        ->and($initialStatus->actor_id)->toBeNull();
    expect($order->customer_id)->toBe($customer->id)
        ->and($order->status)->toBe(OrderStatus::PendingPayment)
        ->and($order->subtotal_kobo)->toBe(1300000)
        ->and($order->discount_kobo)->toBe(0)
        ->and($order->delivery_fee_kobo)->toBe(150000)
        ->and($order->total_kobo)->toBe(1450000)
        ->and($order->currency)->toBe('NGN')
        ->and($order->is_pre_order)->toBeFalse()
        ->and($order->delivery_zone)->toBe('Bodija')
        ->and($order->delivery_window)->toBe('ASAP')
        ->and($order->delivery_street)->toBe($address->street)
        ->and($order->customer_name)->toBe('Amina Ogunleye')
        ->and($order->customer_phone)->toBe($customer->phone)
        ->and($order->idempotency_key)->toBe('checkout-key-1');

    $item = OrderItem::query()->with('variation.product')->firstOrFail();
    expect($item->order_id)->toBe($order->id)
        ->and($item->product_name)->toBe($variation->product->name)
        ->and($item->variation_name)->toBe($variation->name)
        ->and($item->sale_unit)->toBe('kg')
        ->and($item->requested_quantity)->toBe('2.00')
        ->and($item->unit_price_kobo)->toBe(650000)
        ->and($item->line_total_kobo)->toBe(1300000)
        ->and($item->is_pre_order)->toBeFalse()
        ->and($item->pre_order_id)->toBeNull();

    expect(CartItem::query()->count())->toBe(0);

    $this->actingAs($customer, 'web')
        ->get('/order-confirmation?order='.$order->order_number)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/OrderConfirmation')
            ->where('order.order_number', $order->order_number)
            ->where('order.status', 'pending_payment')
            ->where('order.status_label', 'Awaiting payment')
            ->where('order.next_payment_state', 'awaiting_payment_verification')
            ->where('order.total_kobo', 1450000)
            ->where('order.items.0.line_total_kobo', 1300000)
            ->has('order.payment_methods', 3));

    ProductPrice::query()->where('product_variation_id', $variation->id)->update(['price_kobo' => 999999]);
    $variation->product->update(['name' => 'Renamed Product']);
    DeliveryZone::query()->where('name', 'Bodija')->update(['fee_kobo' => 220000]);

    $order->refresh();
    expect($order->subtotal_kobo)->toBe(1300000)
        ->and($order->delivery_fee_kobo)->toBe(150000)
        ->and($order->total_kobo)->toBe(1450000)
        ->and($order->items()->first()->product_name)->not->toBe('Renamed Product')
        ->and($order->items()->first()->unit_price_kobo)->toBe(650000);
});

test('mixed cart creates identifiable unpaid pre-order candidates blocked from fulfilment', function () {
    $customer = checkoutCustomer();
    $address = checkoutAddress($customer);
    $inStock = checkoutVariation();
    checkoutStock($inStock, '10.00');
    $preOrderVariation = checkoutVariation(['is_pre_order_eligible' => true]);

    $this->actingAs($customer, 'web')->post('/cart/items', [
        'product_variation_id' => $inStock->id,
        'quantity' => '1.00',
    ])->assertRedirect();
    $this->actingAs($customer, 'web')->post('/cart/items', [
        'product_variation_id' => $preOrderVariation->id,
        'quantity' => '1.00',
    ])->assertRedirect();

    $payload = checkoutPayload($address);
    $payload['expected_totals_kobo'] = [
        'subtotal_kobo' => 1300000,
        'delivery_fee_kobo' => 150000,
        'total_kobo' => 1450000,
    ];

    $this->actingAs($customer, 'web')->from('/checkout')->post('/checkout', $payload)->assertRedirect();

    $order = Order::query()->firstOrFail();
    expect($order->is_pre_order)->toBeTrue();
    $preOrderItem = OrderItem::query()->where('product_variation_id', $preOrderVariation->id)->firstOrFail();
    $stockItem = OrderItem::query()->where('product_variation_id', $inStock->id)->firstOrFail();

    expect($stockItem->is_pre_order)->toBeFalse()
        ->and($stockItem->pre_order_id)->toBeNull()
        ->and($preOrderItem->is_pre_order)->toBeTrue()
        ->and($preOrderItem->pre_order_id)->not->toBeNull();

    $preOrder = $preOrderItem->preOrder()->firstOrFail();
    expect($preOrder->status)->toBe(PreOrderStatus::AwaitingPayment)
        ->and($preOrder->paid_at)->toBeNull()
        ->and($preOrder->customer_id)->toBe($customer->id)
        ->and($preOrder->requested_quantity)->toBe('1.00');

    expect(app(ListOutstandingPreOrders::class)->handle())->toBe([]);
    expect(fn () => app(ReleasePreOrder::class)->handle($preOrder, User::factory()->staff()->create(['is_active' => true])))
        ->toThrow(ValidationException::class);
});

test('checkout rejects stale price, insufficient stock, invalid zone and mismatched zone', function () {
    $customer = checkoutCustomer();
    $address = checkoutAddress($customer);
    $variation = checkoutVariation();
    $batch = checkoutStock($variation, '5.00');

    $this->actingAs($customer, 'web')
        ->post('/cart/items', ['product_variation_id' => $variation->id, 'quantity' => '2.00'])
        ->assertRedirect();

    ProductPrice::query()->where('product_variation_id', $variation->id)->update(['price_kobo' => 700000]);

    $this->actingAs($customer, 'web')
        ->from('/checkout')->post('/checkout', checkoutPayload($address))
        ->assertRedirect('/checkout')
        ->assertSessionHasErrors('cart');

    expect(Order::query()->count())->toBe(0);

    ProductPrice::query()->where('product_variation_id', $variation->id)->update(['price_kobo' => 650000]);
    $batch->update(['on_hand_quantity' => '1.00']);

    $this->actingAs($customer, 'web')
        ->from('/checkout')->post('/checkout', checkoutPayload($address))
        ->assertRedirect('/checkout')
        ->assertSessionHasErrors('cart');

    expect(Order::query()->count())->toBe(0);

    $batch->update(['on_hand_quantity' => '5.00']);
    $mismatched = checkoutPayload($address);
    $mismatched['delivery_zone'] = 'Mokola';
    $mismatched['expected_totals_kobo']['delivery_fee_kobo'] = 150000;

    $this->actingAs($customer, 'web')
        ->from('/checkout')->post('/checkout', $mismatched)
        ->assertRedirect('/checkout')
        ->assertSessionHasErrors('delivery_zone');

    $inactiveZone = DeliveryZone::query()->where('name', 'Bodija')->firstOrFail();
    $inactiveZone->update(['is_active' => false]);

    $this->actingAs($customer, 'web')
        ->from('/checkout')->post('/checkout', checkoutPayload($address))
        ->assertRedirect('/checkout')
        ->assertSessionHasErrors('delivery_zone');

    expect(Order::query()->count())->toBe(0);
});

test('duplicate checkout submissions do not create duplicate orders', function () {
    $customer = checkoutCustomer();
    $address = checkoutAddress($customer);
    $variation = checkoutVariation();
    checkoutStock($variation, '10.00');
    $token = $customer->createToken('test', ['customer:access'])->plainTextToken;

    $this->actingAs($customer, 'web')
        ->post('/cart/items', ['product_variation_id' => $variation->id, 'quantity' => '2.00'])
        ->assertRedirect();

    $payload = checkoutPayload($address, 'duplicate-key-1');

    $first = $this->withToken($token)->postJson('/api/v1/customer/orders', $payload);
    $first->assertCreated()->assertJsonPath('replayed', false);

    $second = $this->withToken($token)->postJson('/api/v1/customer/orders', $payload);
    $second->assertOk()
        ->assertJsonPath('replayed', true)
        ->assertJsonPath('order.order_number', $first->json('order.order_number'));

    expect(Order::query()->count())->toBe(1);

    $this->actingAs($customer, 'web')
        ->from('/checkout')->post('/checkout', $payload)
        ->assertRedirect('/order-confirmation?order='.$first->json('order.order_number'));

    expect(Order::query()->count())->toBe(1);
});

test('customer can access only their own orders via web and API', function () {
    $owner = checkoutCustomer();
    $other = checkoutCustomer();
    $address = checkoutAddress($owner);
    $otherAddress = checkoutAddress($other);
    $variation = checkoutVariation();
    checkoutStock($variation, '10.00');
    $token = $owner->createToken('test', ['customer:access'])->plainTextToken;
    $otherToken = $other->createToken('test', ['customer:access'])->plainTextToken;

    $this->actingAs($owner, 'web')
        ->post('/cart/items', ['product_variation_id' => $variation->id, 'quantity' => '2.00'])
        ->assertRedirect();
    $this->app['auth']->forgetGuards();

    $created = $this->withToken($token)->postJson('/api/v1/customer/orders', checkoutPayload($address, 'owner-key'));
    $created->assertCreated()->assertJsonPath('order.channel', 'api');
    $orderNumber = $created->json('order.order_number');
    $orderId = $created->json('order.id');

    $this->withToken($token)
        ->getJson('/api/v1/customer/orders/'.$orderId)
        ->assertOk()
        ->assertJsonPath('order.order_number', $orderNumber);

    $this->app['auth']->forgetGuards();
    $this->withToken($otherToken)
        ->getJson('/api/v1/customer/orders/'.$orderId)
        ->assertNotFound();

    $this->app['auth']->forgetGuards();
    $this->withToken($otherToken)
        ->postJson('/api/v1/customer/orders', checkoutPayload($address, 'other-key'))
        ->assertNotFound();

    $this->app['auth']->forgetGuards();
    $this->withToken($token)
        ->getJson('/api/v1/customer/orders')
        ->assertOk()
        ->assertJsonCount(1, 'orders');

    $this->app['auth']->forgetGuards();
    $this->withToken($otherToken)
        ->getJson('/api/v1/customer/orders')
        ->assertOk()
        ->assertJsonCount(0, 'orders');

    $this->app['auth']->forgetGuards();
    $this->actingAs($other, 'web')
        ->get('/order-confirmation?order='.$orderNumber)
        ->assertNotFound();

    $this->app['auth']->forgetGuards();
    $this->actingAs($owner, 'web')
        ->get('/order-confirmation?order='.$orderNumber)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('order.order_number', $orderNumber));

    $this->app['auth']->forgetGuards();

    expect($otherAddress->user_id)->toBe($other->id);
});
