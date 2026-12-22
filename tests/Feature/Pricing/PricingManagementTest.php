<?php

use App\Domains\Catalog\Enums\ProductSaleUnit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Pricing\Models\ProductPrice;
use App\Domains\Pricing\Models\ProductPriceHistory;
use App\Domains\Pricing\Queries\QuoteVariationPrice;
use App\Domains\Pricing\Support\KoboMoney;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

function pricingStaff(string $permission = 'pricing.manage'): User
{
    $staff = User::factory()->staff()->create();
    $permissionModel = Permission::query()->firstOrCreate(
        ['slug' => $permission],
        ['name' => ucfirst($permission)],
    );
    $role = Role::query()->create(['name' => 'Pricing Staff', 'slug' => 'pricing-staff-'.$staff->id]);
    $role->permissions()->attach($permissionModel);
    $staff->roles()->attach($role);

    return $staff->refresh();
}

function pricedVariation(ProductSaleUnit $saleUnit = ProductSaleUnit::Kilogram): ProductVariation
{
    $product = Product::factory()->create([
        'category_id' => ProductCategory::factory(),
        'is_published' => true,
    ]);

    return $product->variations()->create([
        'name' => $saleUnit === ProductSaleUnit::Pack ? 'Family Pack' : 'Boneless',
        'slug' => $saleUnit === ProductSaleUnit::Pack ? 'family-pack' : 'boneless',
        'sale_unit' => $saleUnit,
        'min_quantity' => '0.50',
        'max_quantity' => '10.00',
        'step_quantity' => '0.50',
        'is_active' => true,
    ]);
}

test('staff with pricing permission can set and update prices with full history in integer kobo', function () {
    $staff = pricingStaff();
    $kgVariation = pricedVariation();
    $packVariation = pricedVariation(ProductSaleUnit::Pack);
    $effectiveAt = Carbon::parse('2026-12-22 09:30:00');

    $this->actingAs($staff, 'staff')
        ->put(route('admin.variations.price.update', $kgVariation), [
            'price' => '1250.75',
            'effective_at' => $effectiveAt->toIso8601String(),
        ])
        ->assertRedirect(route('admin.products.show', $kgVariation->product_id))
        ->assertSessionHas('status', 'Selling price updated.');

    $price = $kgVariation->price()->firstOrFail();
    expect($price->price_kobo)->toBe(125075)
        ->and($price->updated_by)->toBe($staff->id)
        ->and($price->effective_at->equalTo($effectiveAt))->toBeTrue();

    $this->assertDatabaseHas('product_price_histories', [
        'product_variation_id' => $kgVariation->id,
        'previous_price_kobo' => null,
        'new_price_kobo' => 125075,
        'actor_id' => $staff->id,
    ]);

    $secondStaff = pricingStaff();
    $laterEffectiveAt = Carbon::parse('2026-12-23 10:00:00');

    $this->actingAs($secondStaff, 'staff')
        ->put(route('admin.variations.price.update', $kgVariation), [
            'price' => '1400.00',
            'effective_at' => $laterEffectiveAt->toIso8601String(),
        ])
        ->assertRedirect();

    expect($kgVariation->price()->firstOrFail()->price_kobo)->toBe(140000);
    $this->assertDatabaseHas('product_price_histories', [
        'product_variation_id' => $kgVariation->id,
        'previous_price_kobo' => 125075,
        'new_price_kobo' => 140000,
        'actor_id' => $secondStaff->id,
    ]);
    expect(ProductPriceHistory::query()->where('product_variation_id', $kgVariation->id)->count())->toBe(2);

    // Per-variation pricing: kg and fixed-pack variations are priced independently.
    $this->actingAs($secondStaff, 'staff')
        ->put(route('admin.variations.price.update', $packVariation), ['price' => '3200'])
        ->assertRedirect();

    expect($packVariation->price()->firstOrFail()->price_kobo)->toBe(320000)
        ->and($kgVariation->price()->firstOrFail()->price_kobo)->toBe(140000);
});

test('only staff with pricing permission can change prices', function () {
    $variation = pricedVariation();
    $catalogOnlyStaff = pricingStaff('catalog.manage');

    $this->actingAs($catalogOnlyStaff, 'staff')
        ->put(route('admin.variations.price.update', $variation), ['price' => '1500'])
        ->assertForbidden();

    $this->actingAs(User::factory()->customer()->create())
        ->put(route('admin.variations.price.update', $variation), ['price' => '1500'])
        ->assertForbidden();

    $this->put(route('admin.variations.price.update', $variation), ['price' => '1500'])
        ->assertForbidden();

    $this->actingAs(User::factory()->staff()->inactive()->create(), 'staff')
        ->put(route('admin.variations.price.update', $variation), ['price' => '1500'])
        ->assertForbidden();

    expect(ProductPrice::query()->count())->toBe(0)
        ->and(ProductPriceHistory::query()->count())->toBe(0);
});

test('invalid price amounts are rejected without writing prices or history', function (string $amount) {
    $staff = pricingStaff();
    $variation = pricedVariation();

    $this->actingAs($staff, 'staff')
        ->put(route('admin.variations.price.update', $variation), ['price' => $amount])
        ->assertRedirect()
        ->assertSessionHasErrors('price');

    expect(ProductPrice::query()->count())->toBe(0)
        ->and(ProductPriceHistory::query()->count())->toBe(0);
})->with(['0', '0.00', '-500', '100.123', 'abc', '1e3']);

test('re-saving the same price and effective timestamp does not duplicate history', function () {
    $staff = pricingStaff();
    $variation = pricedVariation();
    $effectiveAt = Carbon::parse('2026-12-22 12:00:00');

    foreach ([0, 1] as $attempt) {
        $this->actingAs($staff, 'staff')
            ->put(route('admin.variations.price.update', $variation), [
                'price' => '999.50',
                'effective_at' => $effectiveAt->toIso8601String(),
            ])
            ->assertRedirect();
    }

    expect(ProductPriceHistory::query()->where('product_variation_id', $variation->id)->count())->toBe(1);
});

test('a captured price quote stays immutable when catalogue prices change later', function () {
    $staff = pricingStaff();
    $variation = pricedVariation();

    $this->actingAs($staff, 'staff')
        ->put(route('admin.variations.price.update', $variation), ['price' => '1200.00'])
        ->assertRedirect();

    $quote = app(QuoteVariationPrice::class)->handle($variation->fresh());
    expect($quote)->not->toBeNull()
        ->and($quote->unitPriceKobo)->toBe(120000)
        ->and($quote->lineTotalKobo('1.50'))->toBe(180000);

    $this->actingAs($staff, 'staff')
        ->put(route('admin.variations.price.update', $variation), ['price' => '2500.00'])
        ->assertRedirect();

    // Cart/order calculations holding the earlier quote keep the purchase price.
    expect($quote->unitPriceKobo)->toBe(120000)
        ->and($quote->lineTotalKobo('1.50'))->toBe(180000)
        ->and($variation->price()->firstOrFail()->price_kobo)->toBe(250000)
        ->and(app(QuoteVariationPrice::class)->handle($variation->fresh())?->unitPriceKobo)->toBe(250000);
});

test('public catalogue and API expose current variation prices and lowest product price', function () {
    $staff = pricingStaff();
    $product = Product::factory()->create([
        'category_id' => ProductCategory::factory(),
        'is_published' => true,
    ]);
    $kg = $product->variations()->create([
        'name' => 'Boneless', 'slug' => 'boneless', 'sale_unit' => ProductSaleUnit::Kilogram,
        'min_quantity' => '0.50', 'step_quantity' => '0.50', 'is_active' => true,
    ]);
    $pack = $product->variations()->create([
        'name' => 'Family Pack', 'slug' => 'family-pack', 'sale_unit' => ProductSaleUnit::Pack,
        'min_quantity' => '1.00', 'step_quantity' => '1.00', 'is_active' => true,
    ]);

    $this->actingAs($staff, 'staff')
        ->put(route('admin.variations.price.update', $kg), ['price' => '1800'])
        ->assertRedirect();
    $this->actingAs($staff, 'staff')
        ->put(route('admin.variations.price.update', $pack), ['price' => '4500'])
        ->assertRedirect();

    $this->getJson('/api/v1/products/'.$product->slug)
        ->assertOk()
        ->assertJsonPath('product.lowest_price.price_kobo', 180000)
        ->assertJsonPath('product.lowest_price.currency', 'NGN')
        ->assertJsonPath('product.lowest_price.formatted', '₦1,800.00')
        ->assertJsonPath('product.variations.0.price.price_kobo', 180000)
        ->assertJsonPath('product.variations.0.price.formatted', '₦1,800.00')
        ->assertJsonPath('product.variations.1.price.price_kobo', 450000);

    $this->get(route('shop'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Catalogue')
            ->where('products.0.lowest_price.formatted', '₦1,800.00'));

    $this->get(route('product', $product->slug))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/ProductDetail')
            ->where('product.lowest_price.formatted', '₦1,800.00')
            ->has('product.variations', 2)
            ->where('product.variations.0.price.formatted', '₦1,800.00')
            ->where('product.variations.1.price.price_kobo', 450000));
});

test('admin product detail exposes price history and pricing permission flag', function () {
    $staff = pricingStaff();
    $variation = pricedVariation();

    $this->actingAs($staff, 'staff')
        ->put(route('admin.variations.price.update', $variation), ['price' => '999.99'])
        ->assertRedirect();
    $this->actingAs($staff, 'staff')
        ->put(route('admin.variations.price.update', $variation), ['price' => '1050.50'])
        ->assertRedirect();

    $this->actingAs($staff, 'staff')
        ->get(route('admin.products.show', $variation->product_id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/ProductDetail')
            ->where('canManagePricing', true)
            ->has('priceHistories', 2)
            ->where('priceHistories.0.new_price_kobo', 105050)
            ->where('priceHistories.0.previous_price_formatted', '₦999.99')
            ->where('priceHistories.0.new_price_formatted', '₦1,050.50')
            ->where('priceHistories.0.actor', $staff->name));
});

test('kobo money helpers use fixed precision without floats', function () {
    expect(KoboMoney::parseNairaInput('1250.75'))->toBe(125075)
        ->and(KoboMoney::parseNairaInput(42))->toBe(4200)
        ->and(KoboMoney::format(125075))->toBe('₦1,250.75')
        ->and(KoboMoney::format(5))->toBe('₦0.05');
});
