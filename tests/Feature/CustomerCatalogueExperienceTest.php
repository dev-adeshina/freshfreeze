<?php

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Catalog\Queries\FindPublicProduct;
use App\Domains\Catalog\Queries\ListProductCategories;
use App\Domains\Catalog\Queries\ListPublicProducts;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Pricing\Models\ProductPrice;
use Inertia\Testing\AssertableInertia as Assert;

function catalogueVariation(Product $product, array $overrides = []): ProductVariation
{
    return ProductVariation::factory()->create(array_merge([
        'product_id' => $product->id,
        'is_active' => true,
    ], $overrides));
}

function cataloguePrice(ProductVariation $variation, int $priceKobo): ProductPrice
{
    return ProductPrice::query()->create([
        'product_variation_id' => $variation->id,
        'price_kobo' => $priceKobo,
        'effective_at' => now(),
    ]);
}

function catalogueBatch(ProductVariation $variation, string $quantity): InventoryBatch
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

test('shop renders live published products with category and search filters', function () {
    $beef = ProductCategory::factory()->create(['name' => 'Beef', 'slug' => 'beef', 'is_active' => true]);
    $fish = ProductCategory::factory()->create(['name' => 'Fish', 'slug' => 'fish', 'is_active' => true]);

    $published = Product::factory()->published()->create(['category_id' => $beef->id, 'name' => 'Beef Sirloin', 'slug' => 'beef-sirloin']);
    $variation = catalogueVariation($published, ['name' => 'Boneless', 'sale_unit' => 'kg']);
    cataloguePrice($variation, 650000);
    catalogueBatch($variation, '10.00');

    $filteredOut = Product::factory()->published()->create(['category_id' => $fish->id, 'name' => 'Croaker Fish', 'slug' => 'croaker-fish']);
    catalogueVariation($filteredOut, ['name' => 'Whole']);

    $draft = Product::factory()->create(['category_id' => $beef->id, 'name' => 'Draft Beef', 'slug' => 'draft-beef']);

    $this->get('/shop')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Catalogue')
            ->has('products', 2)
            ->has('categories', 2)
            ->where('filters.q', null)
            ->where('filters.category', null)
            ->where('catalogError', null));

    $this->get('/shop?category=beef&q=Sirloin')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Catalogue')
            ->has('products', 1)
            ->where('products.0.id', $published->id)
            ->where('products.0.slug', 'beef-sirloin')
            ->where('products.0.lowest_price.formatted', '₦6,500.00')
            ->where('products.0.variations.0.in_stock', true)
            ->where('filters.q', 'Sirloin')
            ->where('filters.category', 'beef'));

    $this->get('/shop?q=Draft')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Catalogue')
            ->has('products', 0)
            ->where('filters.q', 'Draft'));

    expect($draft->is_published)->toBeFalse();
});

test('product detail shows selected live variation unit price and availability state', function () {
    $category = ProductCategory::factory()->create(['name' => 'Chicken', 'is_active' => true]);
    $product = Product::factory()->published()->create([
        'category_id' => $category->id,
        'name' => 'Whole Chicken',
        'slug' => 'whole-chicken',
        'is_pre_order_eligible' => false,
    ]);

    $inStock = catalogueVariation($product, ['name' => '1kg pack', 'sale_unit' => 'kg', 'sort_order' => 0]);
    cataloguePrice($inStock, 450000);
    catalogueBatch($inStock, '5.00');

    $outOfStock = catalogueVariation($product, ['name' => 'Family pack', 'sale_unit' => 'pack', 'sort_order' => 1]);
    cataloguePrice($outOfStock, 1200000);

    $this->get('/products/whole-chicken')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/ProductDetail')
            ->where('product.id', $product->id)
            ->where('product.storage_condition_label', 'Frozen storage')
            ->has('product.variations', 2)
            ->where('product.variations.0.id', $inStock->id)
            ->where('product.variations.0.price.formatted', '₦4,500.00')
            ->where('product.variations.0.sale_unit', 'kg')
            ->where('product.variations.0.in_stock', true)
            ->where('product.variations.0.available_quantity', '5.00')
            ->where('product.variations.1.id', $outOfStock->id)
            ->where('product.variations.1.in_stock', false)
            ->where('product.variations.1.available_quantity', '0.00')
            ->where('catalogError', null));
});

test('unavailable and pre-order eligible products are clearly distinguished', function () {
    $category = ProductCategory::factory()->create(['is_active' => true]);

    $preOrder = Product::factory()->published()->create([
        'category_id' => $category->id,
        'name' => 'Turkey Wings',
        'slug' => 'turkey-wings',
        'is_pre_order_eligible' => true,
    ]);
    $preOrderVariation = catalogueVariation($preOrder, ['name' => '2kg pack']);
    cataloguePrice($preOrderVariation, 900000);

    $unavailable = Product::factory()->published()->create([
        'category_id' => $category->id,
        'name' => 'Goat Meat',
        'slug' => 'goat-meat',
        'is_pre_order_eligible' => false,
    ]);
    $unavailableVariation = catalogueVariation($unavailable, ['name' => '1kg']);
    cataloguePrice($unavailableVariation, 700000);

    $shop = $this->get('/shop')->assertOk();
    $products = collect($shop->original->getData()['page']['props']['products'])->keyBy('slug');

    expect($products['turkey-wings']['is_pre_order_eligible'])->toBeTrue()
        ->and($products['turkey-wings']['variations'][0]['in_stock'])->toBeFalse()
        ->and($products['goat-meat']['is_pre_order_eligible'])->toBeFalse()
        ->and($products['goat-meat']['variations'][0]['in_stock'])->toBeFalse();

    $this->get('/products/turkey-wings')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/ProductDetail')
            ->where('product.is_pre_order_eligible', true)
            ->where('product.variations.0.in_stock', false));

    $this->get('/products/goat-meat')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/ProductDetail')
            ->where('product.is_pre_order_eligible', false)
            ->where('product.variations.0.in_stock', false));
});

test('shop and product pages expose safe loading empty and api failure states', function () {
    $this->get('/shop?q=nothing')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Catalogue')
            ->has('products', 0)
            ->where('filters.q', 'nothing')
            ->where('catalogError', null));

    $category = ProductCategory::factory()->create(['is_active' => true]);
    $product = Product::factory()->published()->create(['category_id' => $category->id, 'slug' => 'known-product']);
    catalogueVariation($product);

    $this->get('/products/missing-product')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/ProductDetail')
            ->where('product', null)
            ->where('catalogError', null));

    $this->mock(ListPublicProducts::class)
        ->shouldReceive('handle')
        ->andThrow(new RuntimeException('db down'));
    $this->mock(ListProductCategories::class)
        ->shouldReceive('handle')
        ->andThrow(new RuntimeException('db down'));

    $this->get('/shop')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Catalogue')
            ->has('products', 0)
            ->where('catalogError', 'Products could not be loaded right now. Please refresh or try again.'));

    $this->mock(FindPublicProduct::class)
        ->shouldReceive('handle')
        ->andThrow(new RuntimeException('db down'));

    $this->get('/products/known-product')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/ProductDetail')
            ->where('product', null)
            ->where('catalogError', 'This product could not be loaded right now. Please try again.'));
});
