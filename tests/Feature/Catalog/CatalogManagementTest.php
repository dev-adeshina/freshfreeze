<?php

use App\Domains\Catalog\Enums\ProductSaleUnit;
use App\Domains\Catalog\Enums\ProductStorageCondition;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductVariation;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function catalogStaff(): User
{
    $staff = User::factory()->staff()->create();
    $permission = Permission::query()->firstOrCreate(
        ['slug' => 'catalog.manage'],
        ['name' => 'Manage catalogue'],
    );
    $role = Role::query()->create(['name' => 'Catalog Manager', 'slug' => 'catalog-manager-'.$staff->id]);
    $role->permissions()->attach($permission);
    $staff->roles()->attach($role);

    return $staff->refresh();
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function catalogProductPayload(array $overrides = []): array
{
    return [
        'name' => 'Beef Sirloin',
        'description' => 'Boneless beef cut, portioned for grills.',
        'storage_condition' => ProductStorageCondition::Frozen->value,
        'is_published' => false,
        'is_pre_order_eligible' => false,
        'image_disk' => 'public',
        'image_path' => 'products/beef-sirloin.jpg',
        'sort_order' => 1,
        'variations' => [
            [
                'name' => 'Boneless',
                'sale_unit' => ProductSaleUnit::Kilogram->value,
                'min_quantity' => '0.50',
                'max_quantity' => '10.00',
                'step_quantity' => '0.50',
                'is_active' => true,
            ],
        ],
        ...$overrides,
    ];
}

test('staff with catalog permission can create, update, publish and unpublish products', function () {
    $staff = catalogStaff();
    $category = ProductCategory::factory()->create();
    $secondCategory = ProductCategory::factory()->create();

    $this->actingAs($staff, 'staff')
        ->post(route('admin.products.store'), catalogProductPayload(['category_id' => $category->id]))
        ->assertRedirect();

    $product = Product::query()->where('name', 'Beef Sirloin')->firstOrFail();
    $variation = $product->variations()->firstOrFail();

    expect($product->storage_condition)->toBe(ProductStorageCondition::Frozen);
    expect($product->is_published)->toBeFalse();
    expect($variation->sale_unit)->toBe(ProductSaleUnit::Kilogram);
    expect($variation->min_quantity)->toBe('0.50');
    expect($variation->step_quantity)->toBe('0.50');
    $this->assertDatabaseHas('catalog_audits', [
        'event' => 'catalog.product.created',
        'subject_type' => $product->getMorphClass(),
        'subject_id' => $product->id,
        'user_id' => $staff->id,
    ]);

    $this->actingAs($staff, 'staff')
        ->put(route('admin.products.update', $product), catalogProductPayload([
            'category_id' => $secondCategory->id,
            'name' => 'Beef Sirloin Deluxe',
            'storage_condition' => ProductStorageCondition::Chilled->value,
            'is_pre_order_eligible' => true,
            'variations' => [
                [
                    'id' => $variation->id,
                    'name' => 'Boneless Steak',
                    'sale_unit' => ProductSaleUnit::Pack->value,
                    'min_quantity' => '1.00',
                    'max_quantity' => '5.00',
                    'step_quantity' => '1.00',
                    'is_active' => true,
                ],
                [
                    'name' => 'Tenderloin',
                    'sale_unit' => ProductSaleUnit::Kilogram->value,
                    'min_quantity' => '0.25',
                    'max_quantity' => null,
                    'step_quantity' => '0.25',
                    'is_active' => true,
                ],
            ],
        ]))
        ->assertRedirect(route('admin.products.show', $product));

    $product->refresh();
    expect($product->category_id)->toBe($secondCategory->id);
    expect($product->name)->toBe('Beef Sirloin Deluxe');
    expect($product->storage_condition)->toBe(ProductStorageCondition::Chilled);
    expect($product->is_pre_order_eligible)->toBeTrue();
    expect($product->variations()->count())->toBe(2);
    expect($variation->fresh()->name)->toBe('Boneless Steak');
    expect($variation->fresh()->sale_unit)->toBe(ProductSaleUnit::Pack);

    $this->actingAs($staff, 'staff')
        ->post(route('admin.products.publish', $product))
        ->assertRedirect();
    expect($product->fresh()->is_published)->toBeTrue();
    $this->assertDatabaseHas('catalog_audits', [
        'event' => 'catalog.product.published',
        'subject_id' => $product->id,
    ]);

    $this->actingAs($staff, 'staff')
        ->get(route('admin.products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/ProductDetail')
            ->where('product.id', $product->id)
            ->where('canManageCatalog', true)
            ->has('audits', 3));

    $this->actingAs($staff, 'staff')
        ->post(route('admin.products.unpublish', $product))
        ->assertRedirect();
    expect($product->fresh()->is_published)->toBeFalse();
    $this->assertDatabaseHas('catalog_audits', [
        'event' => 'catalog.product.unpublished',
        'subject_id' => $product->id,
    ]);
});

test('staff without catalog permission and customers cannot modify products or categories', function () {
    $staff = User::factory()->staff()->create();
    $customer = User::factory()->customer()->create();
    $category = ProductCategory::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id]);

    foreach ([$staff, $customer] as $actor) {
        $guard = $actor->isStaff() ? 'staff' : 'web';

        $this->actingAs($actor, $guard)
            ->post(route('admin.products.store'), catalogProductPayload(['category_id' => $category->id]))
            ->assertForbidden();

        $this->actingAs($actor, $guard)
            ->put(route('admin.products.update', $product), catalogProductPayload(['category_id' => $category->id]))
            ->assertForbidden();

        $this->actingAs($actor, $guard)
            ->post(route('admin.products.publish', $product))
            ->assertForbidden();

        $this->actingAs($actor, $guard)
            ->post(route('admin.products.unpublish', $product))
            ->assertForbidden();

        $this->actingAs($actor, $guard)
            ->post(route('admin.categories.store'), ['name' => 'Unauthorised Category'])
            ->assertForbidden();
    }

    expect(Product::query()->count())->toBe(1);
    expect($product->fresh()->is_published)->toBeFalse();
    expect(ProductCategory::query()->count())->toBe(1);
});

test('public api exposes only published products in active categories with active variations', function () {
    $activeCategory = ProductCategory::factory()->create(['is_active' => true]);
    $inactiveCategory = ProductCategory::factory()->create(['is_active' => false]);

    $published = Product::factory()->published()->create(['category_id' => $activeCategory->id, 'name' => 'Published Beef']);
    ProductVariation::factory()->create(['product_id' => $published->id, 'name' => 'Boneless', 'sale_unit' => ProductSaleUnit::Kilogram, 'is_active' => true]);
    ProductVariation::factory()->create(['product_id' => $published->id, 'name' => 'Hidden Cut', 'is_active' => false]);

    $unpublished = Product::factory()->create(['category_id' => $activeCategory->id, 'name' => 'Draft Beef']);
    ProductVariation::factory()->create(['product_id' => $unpublished->id, 'name' => 'Draft Cut']);

    $inactiveCategoryProduct = Product::factory()->published()->create(['category_id' => $inactiveCategory->id, 'name' => 'Hidden Chicken']);

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonCount(1, 'products')
        ->assertJsonPath('products.0.id', $published->id)
        ->assertJsonPath('products.0.variations.0.sale_unit', 'kg')
        ->assertJsonPath('products.0.variations.0.min_quantity', '0.50')
        ->assertJsonPath('products.0.variations.0.step_quantity', '0.50')
        ->assertJsonPath('meta.total', 1)
        ->assertJsonMissing(['name' => 'Draft Beef'])
        ->assertJsonMissing(['name' => 'Hidden Chicken'])
        ->assertJsonMissing(['name' => 'Hidden Cut']);

    $this->getJson('/api/v1/products/'.$published->slug)
        ->assertOk()
        ->assertJsonPath('product.id', $published->id);

    $this->getJson('/api/v1/products/'.$published->id)
        ->assertOk()
        ->assertJsonPath('product.id', $published->id);

    $this->getJson('/api/v1/products/'.$unpublished->slug)->assertNotFound();
    $this->getJson('/api/v1/products/'.$inactiveCategoryProduct->slug)->assertNotFound();

    $this->getJson('/api/v1/categories')
        ->assertOk()
        ->assertJsonCount(1, 'categories')
        ->assertJsonPath('categories.0.id', $activeCategory->id)
        ->assertJsonPath('categories.0.published_products_count', 1);
});

test('customer catalogue pages render published products and hide unpublished products', function () {
    $category = ProductCategory::factory()->create(['is_active' => true]);
    $published = Product::factory()->published()->create(['category_id' => $category->id, 'name' => 'Published Turkey']);
    $unpublished = Product::factory()->create(['category_id' => $category->id, 'name' => 'Draft Turkey']);

    $this->get('/shop')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Catalogue')
            ->has('products', 1)
            ->where('products.0.id', $published->id)
            ->has('categories', 1));

    $this->get('/products/'.$published->slug)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/ProductDetail')
            ->where('product.id', $published->id));

    $this->get('/products/'.$unpublished->slug)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/ProductDetail')
            ->where('product', null));
});

test('variations belong to their product and enforce sale unit and quantity rules', function () {
    $category = ProductCategory::factory()->create();
    $first = Product::factory()->create(['category_id' => $category->id]);
    $second = Product::factory()->create(['category_id' => $category->id]);

    $firstVariation = ProductVariation::factory()->create(['product_id' => $first->id, 'name' => 'First Cut']);
    $secondVariation = ProductVariation::factory()->create(['product_id' => $second->id, 'name' => 'Second Cut']);

    $this->actingAs(catalogStaff(), 'staff')
        ->put(route('admin.products.update', $first), catalogProductPayload([
            'category_id' => $category->id,
            'variations' => [[
                'id' => $secondVariation->id,
                'name' => 'Hijacked Cut',
                'sale_unit' => 'kg',
                'min_quantity' => '0.50',
                'max_quantity' => '2.00',
                'step_quantity' => '0.50',
            ]],
        ]))
        ->assertRedirect()
        ->assertSessionHasErrors(['variations.0.id']);

    expect($secondVariation->fresh()->product_id)->toBe($second->id);
    expect($secondVariation->fresh()->name)->toBe('Second Cut');
    expect($first->variations()->pluck('id')->all())->toBe([$firstVariation->id]);
});

test('variation quantity and sale unit rules reject invalid values', function (array $variation, string $field) {
    $category = ProductCategory::factory()->create();

    $this->actingAs(catalogStaff(), 'staff')
        ->post(route('admin.products.store'), catalogProductPayload([
            'category_id' => $category->id,
            'variations' => [$variation],
        ]))
        ->assertRedirect()
        ->assertSessionHasErrors([$field]);
})->with([
    'maximum below minimum' => [[
        'name' => 'Boneless', 'sale_unit' => 'kg', 'min_quantity' => '2.00', 'max_quantity' => '1.00', 'step_quantity' => '0.50',
    ], 'variations.0.max_quantity'],
    'zero minimum' => [[
        'name' => 'Boneless', 'sale_unit' => 'kg', 'min_quantity' => '0', 'max_quantity' => '2.00', 'step_quantity' => '0.50',
    ], 'variations.0.min_quantity'],
    'invalid sale unit' => [[
        'name' => 'Boneless', 'sale_unit' => 'tonne', 'min_quantity' => '0.50', 'max_quantity' => '2.00', 'step_quantity' => '0.50',
    ], 'variations.0.sale_unit'],
]);

test('duplicate variation names within one product are rejected', function () {
    $category = ProductCategory::factory()->create();
    $variation = [
        'name' => 'Whole',
        'sale_unit' => 'kg',
        'min_quantity' => '0.50',
        'max_quantity' => null,
        'step_quantity' => '0.50',
    ];

    $this->actingAs(catalogStaff(), 'staff')
        ->post(route('admin.products.store'), catalogProductPayload([
            'category_id' => $category->id,
            'variations' => [$variation, $variation],
        ]))
        ->assertRedirect()
        ->assertSessionHasErrors(['variations.1.name']);
});

test('storage condition is separate from freshness or quality claims', function (string $storageCondition) {
    $category = ProductCategory::factory()->create();

    $this->actingAs(catalogStaff(), 'staff')
        ->post(route('admin.products.store'), catalogProductPayload([
            'category_id' => $category->id,
            'storage_condition' => $storageCondition,
        ]))
        ->assertRedirect()
        ->assertSessionHasErrors(['storage_condition']);
})->with([
    'fresh claim' => ['fresh'],
    'slaughter claim' => ['slaughtered-today'],
    'temperature claim' => ['temperature-verified'],
]);

test('public product payload exposes storage condition without freshness assertions', function () {
    $category = ProductCategory::factory()->create();
    $product = Product::factory()->published()->create([
        'category_id' => $category->id,
        'storage_condition' => ProductStorageCondition::Frozen,
    ]);

    $response = $this->getJson('/api/v1/products/'.$product->slug)
        ->assertOk()
        ->assertJsonPath('product.storage_condition', 'frozen')
        ->assertJsonPath('product.storage_condition_label', 'Frozen storage');

    expect($response->json('product'))->not->toHaveKeys([
        'is_fresh', 'freshness_claim', 'temperature_verified', 'slaughtered_today',
    ]);
});

test('media references accept storage keys and http urls and reject binary or unsafe references', function (?string $imageDisk, string $imagePath, bool $valid) {
    $category = ProductCategory::factory()->create();
    Storage::fake('public');

    $request = $this->actingAs(catalogStaff(), 'staff')
        ->post(route('admin.products.store'), catalogProductPayload([
            'category_id' => $category->id,
            'is_published' => true,
            'image_disk' => $imageDisk,
            'image_path' => $imagePath,
        ]));

    if (! $valid) {
        $request->assertRedirect()->assertSessionHasErrors($imageDisk === 'unknown' ? ['image_disk'] : ['image_path']);

        return;
    }

    $request->assertRedirect();
    $product = Product::query()->where('name', 'Beef Sirloin')->firstOrFail();

    expect($product->image_disk)->toBe($imageDisk === 'public' ? 'public' : null);
    expect($product->image_path)->toBe($imagePath);

    $this->getJson('/api/v1/products/'.$product->slug)
        ->assertOk()
        ->assertJsonPath('product.image_url', $imageDisk === 'public'
            ? Storage::disk('public')->url($imagePath)
            : $imagePath);
})->with([
    'storage key' => ['public', 'products/beef-sirloin.jpg', true],
    'external image url' => [null, 'https://example.com/images/beef.jpg', true],
    'binary data uri' => ['public', 'data:image/png;base64,iVBORw0KGgo=', false],
    'path traversal' => ['public', '../secrets/beef.jpg', false],
    'absolute path' => ['public', '/etc/passwd', false],
    'javascript scheme' => ['public', 'javascript:alert(1)', false],
    'unknown disk' => ['unknown', 'products/beef.jpg', false],
]);

test('products table stores media references only and no binary image columns', function () {
    $columns = Schema::getColumnListing('products');

    expect($columns)->toContain('image_disk', 'image_path');
    expect($columns)->not->toContain('image', 'image_data', 'image_binary', 'photo', 'blob');
    expect(Schema::getColumnType('products', 'image_path'))->toBeIn(['string', 'varchar']);
});

test('staff with catalog permission can create and update categories', function () {
    $staff = catalogStaff();
    $category = ProductCategory::factory()->create();

    $this->actingAs($staff, 'staff')
        ->post(route('admin.categories.store'), [
            'name' => 'Beef',
            'description' => 'Beef cuts and packs.',
            'sort_order' => 1,
            'is_active' => true,
        ])
        ->assertRedirect();

    $created = ProductCategory::query()->where('name', 'Beef')->firstOrFail();
    expect($created->slug)->toBe('beef');
    $this->assertDatabaseHas('catalog_audits', [
        'event' => 'catalog.category.created',
        'subject_id' => $created->id,
    ]);

    $this->actingAs($staff, 'staff')
        ->put(route('admin.categories.update', $category), [
            'name' => 'Poultry',
            'description' => null,
            'sort_order' => 0,
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.categories.index'));

    expect($category->fresh()->name)->toBe('Poultry');
    expect($category->fresh()->is_active)->toBeFalse();
    $this->assertDatabaseHas('catalog_audits', [
        'event' => 'catalog.category.updated',
        'subject_id' => $category->id,
    ]);
});
