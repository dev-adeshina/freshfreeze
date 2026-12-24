<?php

use App\Domains\Catalog\Enums\ProductSaleUnit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Customer\Models\CustomerAddress;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Order\Models\Order;
use App\Domains\Pricing\Models\ProductPrice;
use App\Domains\Promotion\Models\OrderPackage;
use App\Domains\Promotion\Models\PromotionalPackage;
use App\Domains\Promotion\Models\QuotationRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

function promotionStaff(bool $canManage = true): User
{
    $staff = User::factory()->staff()->create();

    if ($canManage) {
        $permission = Permission::query()->firstOrCreate(
            ['slug' => 'promotions.manage'],
            ['name' => 'Manage promotional packages and quotations'],
        );
        $role = Role::query()->create([
            'name' => 'Promotion Manager',
            'slug' => 'promotion-manager-'.$staff->id,
        ]);
        $role->permissions()->attach($permission);
        $staff->roles()->attach($role);
    }

    return $staff->refresh();
}

function promotionVariation(string $name, int $priceKobo): ProductVariation
{
    $category = ProductCategory::factory()->create(['is_active' => true]);
    $product = Product::factory()->published()->create([
        'category_id' => $category->id,
        'name' => $name,
        'is_published' => true,
        'is_pre_order_eligible' => false,
    ]);
    $variation = ProductVariation::factory()->create([
        'product_id' => $product->id,
        'name' => 'Standard',
        'sale_unit' => ProductSaleUnit::Kilogram,
        'min_quantity' => '1.00',
        'max_quantity' => '20.00',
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

function promotionStock(ProductVariation $variation, string $quantity): void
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

function promotionAddress(User $customer): CustomerAddress
{
    return $customer->addresses()->create([
        'label' => 'Home',
        'street' => '12 Awolowo Avenue',
        'city' => 'Ibadan',
        'state' => 'Oyo',
        'delivery_zone' => 'Bodija',
        'is_default' => true,
    ]);
}

test('authorized staff can configure published packages and unauthorized staff cannot create or update them', function () {
    $authorized = promotionStaff();
    $unauthorized = promotionStaff(false);
    $variation = promotionVariation('Party Chicken', 650000);

    $this->actingAs($authorized, 'staff')
        ->post(route('admin.packages.store'), [
            'name' => 'Family Chicken Box',
            'description' => 'A convenient party package.',
            'status' => 'published',
            'publish_starts_at' => null,
            'publish_ends_at' => null,
            'discount_type' => 'percentage',
            'discount_value' => '10',
            'items' => [
                ['product_variation_id' => $variation->id, 'quantity' => '2.00'],
            ],
        ])
        ->assertRedirect();

    $package = PromotionalPackage::query()->where('slug', 'family-chicken-box')->firstOrFail();
    expect($package->discount_value)->toBe('10.00')
        ->and($package->items()->firstOrFail()->quantity)->toBe('2.00')
        ->and($package->created_by)->toBe($authorized->id);

    $this->actingAs($unauthorized, 'staff')
        ->post(route('admin.packages.store'), [
            'name' => 'Unauthorized Package',
            'status' => 'draft',
            'discount_type' => 'percentage',
            'discount_value' => '5',
            'items' => [['product_variation_id' => $variation->id, 'quantity' => '1']],
        ])
        ->assertForbidden();

    $this->actingAs($unauthorized, 'staff')
        ->put(route('admin.packages.update', $package), [
            'name' => 'Unauthorized Update',
            'status' => 'draft',
            'discount_type' => 'percentage',
            'discount_value' => '5',
            'items' => [['product_variation_id' => $variation->id, 'quantity' => '1']],
        ])
        ->assertForbidden();
});

test('published packages show server calculated discounts and reject unavailable stock', function () {
    $staff = promotionStaff();
    $customer = User::factory()->customer()->create();
    $variation = promotionVariation('Party Chicken', 650000);
    promotionStock($variation, '1.00');

    $this->actingAs($staff, 'staff')
        ->post(route('admin.packages.store'), [
            'name' => 'Family Chicken Box',
            'status' => 'published',
            'discount_type' => 'percentage',
            'discount_value' => '10',
            'items' => [['product_variation_id' => $variation->id, 'quantity' => '2.00']],
        ])
        ->assertRedirect();

    $package = PromotionalPackage::query()->firstOrFail();

    $this->getJson('/api/v1/packages')
        ->assertOk()
        ->assertJsonPath('packages.0.name', 'Family Chicken Box')
        ->assertJsonPath('packages.0.regular_unit_price_kobo', 1300000)
        ->assertJsonPath('packages.0.discount_per_unit_kobo', 130000)
        ->assertJsonPath('packages.0.unit_price_kobo', 1170000)
        ->assertJsonPath('packages.0.is_available', false);

    $this->actingAs($customer, 'web')
        ->post('/cart/packages', [
            'package_id' => $package->id,
            'package_quantity' => 1,
            'unit_price_kobo' => 1,
        ])
        ->assertSessionHasErrors('package');
});

test('package checkout snapshots contents and discount server side', function () {
    $staff = promotionStaff();
    $customer = User::factory()->customer()->create(['name' => 'Package Customer']);
    $address = promotionAddress($customer);
    $variation = promotionVariation('Party Chicken', 650000);
    promotionStock($variation, '5.00');

    $this->actingAs($staff, 'staff')
        ->post(route('admin.packages.store'), [
            'name' => 'Family Chicken Box',
            'status' => 'published',
            'discount_type' => 'percentage',
            'discount_value' => '10',
            'items' => [['product_variation_id' => $variation->id, 'quantity' => '2.00']],
        ])
        ->assertRedirect();

    $package = PromotionalPackage::query()->firstOrFail();

    $this->actingAs($customer, 'web')
        ->post('/cart/packages', [
            'package_id' => $package->id,
            'package_quantity' => 1,
            'unit_price_kobo' => 1,
            'line_total_kobo' => 1,
        ])
        ->assertRedirect();

    $this->actingAs($customer, 'web')
        ->post('/checkout', [
            'delivery_address_id' => $address->id,
            'delivery_zone' => 'Bodija',
            'delivery_window' => 'ASAP',
            'idempotency_key' => 'package-checkout-key',
        ])
        ->assertRedirect();

    $order = Order::query()->firstOrFail();
    $orderPackage = OrderPackage::query()->where('order_id', $order->id)->firstOrFail();

    expect($order->subtotal_kobo)->toBe(1300000)
        ->and($order->discount_kobo)->toBe(130000)
        ->and($order->total_kobo)->toBe(1320000)
        ->and($orderPackage->regular_unit_price_kobo)->toBe(1300000)
        ->and($orderPackage->discount_per_unit_kobo)->toBe(130000)
        ->and($orderPackage->unit_price_kobo)->toBe(1170000)
        ->and($orderPackage->discount_kobo)->toBe(130000)
        ->and($orderPackage->line_total_kobo)->toBe(1170000)
        ->and($orderPackage->contents_snapshot)->toHaveCount(1)
        ->and($orderPackage->contents_snapshot[0]['quantity'])->toBe('2.00');

    $package->update(['discount_value' => '20']);
    $variation->price()->update(['price_kobo' => 999999]);
    $variation->product->update(['name' => 'Renamed Chicken']);

    $orderPackage->refresh();
    expect($orderPackage->regular_unit_price_kobo)->toBe(1300000)
        ->and($orderPackage->discount_per_unit_kobo)->toBe(130000)
        ->and($orderPackage->contents_snapshot[0]['product_name'])->not->toBe('Renamed Chicken');
});

test('authenticated customers can submit distinguishable quotation requests and staff can review them', function () {
    $customer = User::factory()->customer()->create([
        'name' => 'Bulk Buyer',
        'email' => 'bulk@example.com',
    ]);
    $staff = promotionStaff();

    $this->actingAs($customer, 'web')
        ->post('/quotations', [
            'subject' => 'Wedding meat package',
            'request_details' => 'Please quote for 20 kg of mixed cuts for a wedding event.',
        ])
        ->assertRedirect();

    $quotation = QuotationRequest::query()->firstOrFail();
    expect($quotation->customer_id)->toBe($customer->id)
        ->and($quotation->status->value)->toBe('pending')
        ->and($quotation->customer_name)->toBe('Bulk Buyer')
        ->and(Order::query()->count())->toBe(0);

    $this->actingAs($staff, 'staff')
        ->post(route('admin.quotations.review', $quotation), [
            'status' => 'reviewed',
            'review_notes' => 'We have prepared a custom quote.',
        ])
        ->assertRedirect();

    $quotation->refresh();
    expect($quotation->status->value)->toBe('reviewed')
        ->and($quotation->reviewed_by)->toBe($staff->id)
        ->and($quotation->review_notes)->toBe('We have prepared a custom quote.');
});
