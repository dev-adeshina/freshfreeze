<?php

use App\Domains\Catalog\Enums\ProductSaleUnit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Customer\Models\CustomerAddress;
use App\Domains\Delivery\Models\DeliveryZone;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Domains\Pricing\Models\ProductPrice;
use App\Domains\Promotion\Enums\PackageDiscountType;
use App\Domains\Promotion\Enums\PromotionalPackageStatus;
use App\Domains\Promotion\Enums\QuotationRequestStatus;
use App\Domains\Promotion\Models\CartPackageItem;
use App\Domains\Promotion\Models\OrderPackage;
use App\Domains\Promotion\Models\PromotionalPackage;
use App\Domains\Promotion\Models\QuotationRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function promoStaff(): User
{
    $staff = User::factory()->staff()->create();
    $permission = Permission::query()->firstOrCreate(
        ['slug' => 'promotions.manage'],
        ['name' => 'Manage promotional packages and quotations'],
    );
    $role = Role::query()->create(['name' => 'Promotion Manager', 'slug' => 'promotion-manager-'.$staff->id]);
    $role->permissions()->attach($permission);
    $staff->roles()->attach($role);

    return $staff->refresh();
}

function promoCustomer(string $name = 'Amina Bulk'): User
{
    return User::factory()->customer()->create(['name' => $name]);
}

function promoVariation(string $name, int $priceKobo = 500000, string $unit = 'kg'): ProductVariation
{
    $category = ProductCategory::factory()->create(['is_active' => true]);
    $product = Product::factory()->published()->create([
        'category_id' => $category->id,
        'name' => $name.' Product',
        'is_published' => true,
    ]);

    $variation = ProductVariation::factory()->create([
        'product_id' => $product->id,
        'name' => $name,
        'sale_unit' => ProductSaleUnit::from($unit),
        'min_quantity' => '1.00',
        'max_quantity' => '50.00',
        'step_quantity' => '1.00',
        'is_active' => true,
    ]);

    ProductPrice::query()->create([
        'product_variation_id' => $variation->id,
        'price_kobo' => $priceKobo,
        'effective_at' => now(),
    ]);

    return $variation;
}

function promoStock(ProductVariation $variation, string $quantity): void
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

function promoAddress(User $customer, string $zone = 'Bodija'): CustomerAddress
{
    DeliveryZone::query()->updateOrCreate(
        ['name' => 'Bodija'],
        [
            'slug' => 'bodija',
            'fee_kobo' => 150000,
            'estimated_minutes_min' => 30,
            'estimated_minutes_max' => 60,
            'delivery_windows' => ['ASAP', 'Tomorrow Morning'],
            'is_active' => true,
            'sort_order' => 1,
        ],
    );

    return $customer->addresses()->create([
        'label' => 'Home',
        'street' => '10 Ring Road',
        'city' => 'Ibadan',
        'state' => 'Oyo',
        'delivery_zone' => $zone,
        'is_default' => true,
    ]);
}

test('only authorized staff can create and update promotional packages', function () {
    $staff = promoStaff();
    $unauthorizedStaff = User::factory()->staff()->create();
    $customer = promoCustomer();
    $v1 = promoVariation('Beef Chunk', 600000);
    $v2 = promoVariation('Chicken Thigh', 400000);

    $payload = [
        'name' => 'Weekend BBQ Feast',
        'description' => 'Generous pack for weekend gatherings',
        'status' => PromotionalPackageStatus::Published->value,
        'publish_starts_at' => null,
        'publish_ends_at' => null,
        'discount_type' => PackageDiscountType::Percentage->value,
        'discount_value' => '10',
        'items' => [
            ['product_variation_id' => $v1->id, 'quantity' => '2.00'],
            ['product_variation_id' => $v2->id, 'quantity' => '3.00'],
        ],
    ];

    $this->actingAs($customer, 'web')
        ->post('/admin/packages', $payload)
        ->assertRedirect(route('admin.login'));

    $this->actingAs($unauthorizedStaff, 'staff')
        ->post('/admin/packages', $payload)
        ->assertForbidden();

    $this->actingAs($staff, 'staff')
        ->post('/admin/packages', $payload)
        ->assertRedirect(route('admin.packages.index'));

    $package = PromotionalPackage::query()->where('slug', 'weekend-bbq-feast')->firstOrFail();
    expect($package->name)->toBe('Weekend BBQ Feast')
        ->and($package->created_by)->toBe($staff->id)
        ->and($package->items()->count())->toBe(2);

    $this->actingAs($unauthorizedStaff, 'staff')
        ->put('/admin/packages/'.$package->id, array_merge($payload, ['name' => 'Hacked Package']))
        ->assertForbidden();

    $this->actingAs($staff, 'staff')
        ->put('/admin/packages/'.$package->id, array_merge($payload, [
            'name' => 'Weekend BBQ Feast Super',
            'discount_value' => '15',
        ]))
        ->assertRedirect(route('admin.packages.index'));

    $package->refresh();
    expect($package->name)->toBe('Weekend BBQ Feast Super')
        ->and($package->discount_value)->toBe('15.00')
        ->and($package->updated_by)->toBe($staff->id);
});

test('package discount calculation is server-side and packages are displayed in catalogue and API', function () {
    $v1 = promoVariation('Beef Stew Cut', 100000); // ₦1,000.00
    $v2 = promoVariation('Whole Chicken', 200000); // ₦2,000.00
    promoStock($v1, '20.00');
    promoStock($v2, '20.00');

    $staff = promoStaff();
    $package = PromotionalPackage::query()->create([
        'name' => 'Family Bundle',
        'slug' => 'family-bundle',
        'description' => 'Great value for families',
        'status' => PromotionalPackageStatus::Published,
        'discount_type' => PackageDiscountType::Percentage,
        'discount_value' => '10',
        'created_by' => $staff->id,
    ]);
    $package->items()->createMany([
        ['product_variation_id' => $v1->id, 'quantity' => '2.00'], // 2 * 1,000 = 2,000
        ['product_variation_id' => $v2->id, 'quantity' => '1.00'], // 1 * 2,000 = 2,000 => subtotal 4,000; 10% off = 3,600
    ]);

    $this->get('/shop')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Catalogue')
            ->has('packages', 1)
            ->where('packages.0.name', 'Family Bundle')
            ->where('packages.0.regular_unit_price_kobo', 400000)
            ->where('packages.0.discount_per_unit_kobo', 40000)
            ->where('packages.0.unit_price_kobo', 360000)
            ->where('packages.0.is_available', true));

    $response = $this->getJson('/api/v1/packages');
    $response->assertOk()
        ->assertJsonPath('packages.0.slug', 'family-bundle')
        ->assertJsonPath('packages.0.regular_unit_price_kobo', 400000)
        ->assertJsonPath('packages.0.discount_per_unit_kobo', 40000)
        ->assertJsonPath('packages.0.unit_price_kobo', 360000);
});

test('package cannot be purchased if required items are unavailable under full-stock policy', function () {
    $customer = promoCustomer();
    $v1 = promoVariation('Short Ribs', 500000);
    $v2 = promoVariation('Goat Meat', 600000);

    // Only stock v1, leave v2 empty
    promoStock($v1, '10.00');

    $package = PromotionalPackage::query()->create([
        'name' => 'Ribs & Goat Combo',
        'slug' => 'ribs-goat-combo',
        'status' => PromotionalPackageStatus::Published,
        'discount_type' => PackageDiscountType::Fixed,
        'discount_value' => '500', // ₦500 off
    ]);
    $package->items()->createMany([
        ['product_variation_id' => $v1->id, 'quantity' => '1.00'],
        ['product_variation_id' => $v2->id, 'quantity' => '1.00'],
    ]);

    $this->actingAs($customer, 'web')
        ->post('/cart/packages', ['package_id' => $package->id, 'package_quantity' => 1])
        ->assertSessionHasErrors(['package']);

    expect(CartPackageItem::query()->count())->toBe(0);

    // Stock up v2 with sufficient quantity
    promoStock($v2, '5.00');

    $this->actingAs($customer, 'web')
        ->post('/cart/packages', ['package_id' => $package->id, 'package_quantity' => 1])
        ->assertRedirect();

    expect(CartPackageItem::query()->count())->toBe(1);

    // Adding more packages than available stock fails
    $cartPackageItem = CartPackageItem::query()->firstOrFail();
    $this->actingAs($customer, 'web')
        ->put('/cart/packages/'.$cartPackageItem->id, ['package_quantity' => 10])
        ->assertSessionHasErrors(['package']);
});

test('package contents and price are snapshotted on order during checkout', function () {
    $customer = promoCustomer();
    $address = promoAddress($customer);
    $v1 = promoVariation('Chicken Drumsticks', 100000); // ₦1,000.00
    $v2 = promoVariation('Beef Mince', 200000); // ₦2,000.00
    promoStock($v1, '20.00');
    promoStock($v2, '20.00');

    $package = PromotionalPackage::query()->create([
        'name' => 'Party Pack A',
        'slug' => 'party-pack-a',
        'status' => PromotionalPackageStatus::Published,
        'discount_type' => PackageDiscountType::Percentage,
        'discount_value' => '10',
    ]);
    $package->items()->createMany([
        ['product_variation_id' => $v1->id, 'quantity' => '2.00'], // 2 * 1,000 = 2,000
        ['product_variation_id' => $v2->id, 'quantity' => '1.00'], // 1 * 2,000 = 2,000 => subtotal 4,000; 10% = 400 off; unit = 3,600
    ]);

    $this->actingAs($customer, 'web')
        ->post('/cart/packages', ['package_id' => $package->id, 'package_quantity' => 2])
        ->assertRedirect();

    // 2 packages: regular subtotal = 8,000.00 (800,000 kobo), discount = 800.00 (80,000 kobo), net = 7,200.00 (720,000 kobo)
    // Delivery fee = 1,500.00 (150,000 kobo), total = 8,700.00 (870,000 kobo)
    $payload = [
        'delivery_address_id' => $address->id,
        'delivery_zone' => 'Bodija',
        'delivery_window' => 'ASAP',
        'idempotency_key' => 'package-checkout-test-1',
        'expected_totals_kobo' => [
            'subtotal_kobo' => 800000,
            'discount_kobo' => 80000,
            'delivery_fee_kobo' => 150000,
            'total_kobo' => 870000,
        ],
    ];

    $this->actingAs($customer, 'web')
        ->post('/checkout', $payload)
        ->assertRedirect();

    $order = Order::query()->where('customer_id', $customer->id)->firstOrFail();
    expect($order->subtotal_kobo)->toBe(800000)
        ->and($order->discount_kobo)->toBe(80000)
        ->and($order->delivery_fee_kobo)->toBe(150000)
        ->and($order->total_kobo)->toBe(870000)
        ->and($order->packages()->count())->toBe(1);

    /** @var OrderPackage $orderPackage */
    $orderPackage = $order->packages()->firstOrFail();
    expect($orderPackage->package_name)->toBe('Party Pack A')
        ->and($orderPackage->package_quantity)->toBe(2)
        ->and($orderPackage->regular_unit_price_kobo)->toBe(400000)
        ->and($orderPackage->discount_per_unit_kobo)->toBe(40000)
        ->and($orderPackage->unit_price_kobo)->toBe(360000)
        ->and($orderPackage->discount_kobo)->toBe(80000)
        ->and($orderPackage->line_total_kobo)->toBe(720000)
        ->and(count($orderPackage->contents_snapshot))->toBe(2);

    expect(CartPackageItem::query()->count())->toBe(0);

    // Order items are created for fulfillment
    expect(OrderItem::query()->where('order_id', $order->id)->count())->toBe(2);

    // Price manipulation on catalog does not alter immutable snapshot
    ProductPrice::query()->where('product_variation_id', $v1->id)->update(['price_kobo' => 999999]);
    $orderPackage->refresh();
    expect($orderPackage->unit_price_kobo)->toBe(360000);
});

test('quotation requests are distinguishable from paid orders and reviewable by authorized staff', function () {
    $customer = promoCustomer('Alhaji Bulk');
    $staff = promoStaff();

    $quotationPayload = [
        'subject' => 'Eid bulk celebration meat',
        'request_details' => 'Need 100kg of whole chicken and 50kg beef sirloin delivered to Bodija on Friday morning.',
    ];

    // Customer submits quotation request via web
    $this->actingAs($customer, 'web')
        ->post('/quotations', $quotationPayload)
        ->assertRedirect(route('quotations.index'));

    $quote = QuotationRequest::query()->where('customer_id', $customer->id)->firstOrFail();
    expect($quote->subject)->toBe('Eid bulk celebration meat')
        ->and($quote->customer_name)->toBe('Alhaji Bulk')
        ->and($quote->status)->toBe(QuotationRequestStatus::Pending);

    // Quotation requests do NOT create an Order record
    expect(Order::query()->where('customer_id', $customer->id)->count())->toBe(0);

    // Customer can view their quotation requests
    $this->actingAs($customer, 'web')
        ->get('/quotations')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/QuotationRequests')
            ->has('quotationRequests', 1)
            ->where('quotationRequests.0.subject', 'Eid bulk celebration meat')
            ->where('quotationRequests.0.status', 'pending'));

    // Staff can review and decline or approve with notes
    $this->actingAs($staff, 'staff')
        ->post('/admin/quotations/'.$quote->id.'/review', [
            'status' => 'reviewed',
            'review_notes' => 'Contacted customer on WhatsApp with custom quote of ₦450,000.',
        ])
        ->assertRedirect(route('admin.quotations.index'));

    $quote->refresh();
    expect($quote->status)->toBe(QuotationRequestStatus::Reviewed)
        ->and($quote->reviewed_by)->toBe($staff->id)
        ->and($quote->review_notes)->toContain('450,000')
        ->and($quote->reviewed_at)->not->toBeNull();

    // Still no order created
    expect(Order::query()->where('customer_id', $customer->id)->count())->toBe(0);
});

test('api v1 supports package listing, cart package item lifecycle and quotation request submission', function () {
    $customer = promoCustomer('API Customer');
    $token = $customer->createToken('test-api', ['customer:access'])->plainTextToken;
    $v = promoVariation('API Cut', 300000);
    promoStock($v, '20.00');

    $package = PromotionalPackage::query()->create([
        'name' => 'API Bundle',
        'slug' => 'api-bundle',
        'status' => PromotionalPackageStatus::Published,
        'discount_type' => PackageDiscountType::Percentage,
        'discount_value' => '10',
    ]);
    $package->items()->create(['product_variation_id' => $v->id, 'quantity' => '2.00']);

    // 1. List packages
    $this->getJson('/api/v1/packages')
        ->assertOk()
        ->assertJsonPath('packages.0.name', 'API Bundle');

    // 2. Add package to cart
    $addResponse = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/customer/cart/packages', [
            'package_id' => $package->id,
            'package_quantity' => 1,
        ]);
    $addResponse->assertCreated()
        ->assertJsonPath('cart.packages.0.name', 'API Bundle')
        ->assertJsonPath('cart.packages.0.package_quantity', 1);

    $cartPackageItemId = CartPackageItem::query()->firstOrFail()->id;

    // 3. Update cart package item quantity
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->putJson('/api/v1/customer/cart/packages/'.$cartPackageItemId, [
            'package_quantity' => 2,
        ])
        ->assertOk()
        ->assertJsonPath('cart.packages.0.package_quantity', 2);

    // 4. Submit quotation request via API
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/customer/quotation-requests', [
            'subject' => 'API Bulk Order',
            'request_details' => 'Need 50 packages of API bundle for catering.',
        ])
        ->assertCreated()
        ->assertJsonPath('quotation_request.subject', 'API Bulk Order');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/customer/quotation-requests')
        ->assertOk()
        ->assertJsonCount(1, 'quotation_requests');

    // 5. Remove package from cart
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson('/api/v1/customer/cart/packages/'.$cartPackageItemId)
        ->assertOk()
        ->assertJsonCount(0, 'cart.packages');
});
