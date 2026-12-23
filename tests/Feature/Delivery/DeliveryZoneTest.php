<?php

use App\Domains\Delivery\Models\DeliveryZone;
use App\Domains\Delivery\Queries\CalculateDeliveryFee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function deliveryStaff(): User
{
    $staff = User::factory()->staff()->create();
    $permission = Permission::query()->firstOrCreate(
        ['slug' => 'delivery.manage'],
        ['name' => 'Manage delivery zones'],
    );
    $role = Role::query()->create(['name' => 'Delivery Manager', 'slug' => 'delivery-manager-'.$staff->id]);
    $role->permissions()->attach($permission);
    $staff->roles()->attach($role);

    return $staff->refresh();
}

function deliveryAddressPayload(array $overrides = []): array
{
    return [
        'label' => 'Home',
        'street' => '12 Awolowo Avenue',
        'city' => 'Ibadan',
        'state' => 'Oyo',
        'delivery_zone' => 'Bodija',
        ...$overrides,
    ];
}

test('initial Ibadan delivery zones are configured with approved fees and windows', function () {
    $zones = DeliveryZone::query()->orderBy('sort_order')->get();

    expect($zones->pluck('name')->all())->toBe([
        'Bodija',
        'Mokola',
        'Ring Road',
        'Challenge',
        'Oluyole',
        'Akobo',
        'Moniya',
        'Ojoo',
    ]);
    expect($zones->every(fn (DeliveryZone $zone): bool => $zone->is_active
        && $zone->fee_kobo >= 100000
        && $zone->fee_kobo <= 250000
        && $zone->delivery_windows === ['ASAP', 'Evening', 'Tomorrow Morning']))->toBeTrue();

    $this->getJson('/api/v1/delivery-zones')
        ->assertOk()
        ->assertJsonPath('zones.0.name', 'Bodija')
        ->assertJsonPath('zones.0.fee_kobo', 150000)
        ->assertJsonPath('zones.0.delivery_windows', ['ASAP', 'Evening', 'Tomorrow Morning'])
        ->assertJsonCount(8, 'zones');
});

test('staff with delivery permission can configure zones fees and windows', function () {
    $staff = deliveryStaff();

    $this->actingAs($staff, 'staff')
        ->get('/admin/delivery')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Delivery')
            ->where('canManageDelivery', true)
            ->has('zones', 8));

    $this->actingAs($staff, 'staff')
        ->post('/admin/delivery-zones', [
            'name' => 'Oke-Ado',
            'fee' => '1650.00',
            'delivery_windows' => ['ASAP', 'Evening'],
            'is_active' => true,
            'sort_order' => 9,
        ])
        ->assertRedirect(route('admin.delivery.index'));

    $zone = DeliveryZone::query()->where('name', 'Oke-Ado')->firstOrFail();
    expect($zone->fee_kobo)->toBe(165000);
    expect($zone->delivery_windows)->toBe(['ASAP', 'Evening']);
    expect($zone->slug)->toBe('oke-ado');

    $this->actingAs($staff, 'staff')
        ->put('/admin/delivery-zones/'.$zone->id, [
            'name' => 'Oke-Ado',
            'fee' => '1900',
            'delivery_windows' => ['Tomorrow Morning'],
            'is_active' => false,
            'sort_order' => 9,
        ])
        ->assertRedirect(route('admin.delivery.index'));

    $zone->refresh();
    expect($zone->fee_kobo)->toBe(190000);
    expect($zone->delivery_windows)->toBe(['Tomorrow Morning']);
    expect($zone->is_active)->toBeFalse();

    $this->getJson('/api/v1/delivery-zones')->assertJsonMissing(['name' => 'Oke-Ado']);
    $this->postJson('/api/v1/delivery-fee', ['delivery_zone_id' => $zone->id])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['delivery_zone']);
});

test('admin delivery configuration requires staff authentication and delivery permission', function () {
    $customer = User::factory()->customer()->create();
    $staffWithoutPermission = User::factory()->staff()->create();
    $zone = DeliveryZone::query()->firstOrFail();

    $this->get('/admin/delivery')->assertRedirect(route('admin.login'));
    $this->actingAs($customer, 'web')->get('/admin/delivery')->assertRedirect(route('admin.login'));
    $this->actingAs($staffWithoutPermission, 'staff')->get('/admin/delivery')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('canManageDelivery', false));

    $payload = [
        'name' => 'Unauthorised Zone',
        'fee' => '1500',
        'delivery_windows' => ['ASAP'],
    ];

    $this->actingAs($staffWithoutPermission, 'staff')->post('/admin/delivery-zones', $payload)->assertForbidden();
    $this->actingAs($staffWithoutPermission, 'staff')
        ->put('/admin/delivery-zones/'.$zone->id, [
            'name' => $zone->name,
            'fee' => '9999',
            'delivery_windows' => ['ASAP'],
            'is_active' => true,
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('delivery_zones', ['name' => 'Unauthorised Zone']);
    expect($zone->fresh()->fee_kobo)->not->toBe(999900);
});

test('only active zones are accepted for addresses and checkout fee calculation', function () {
    $customer = User::factory()->customer()->create();
    $token = $customer->createToken('test', ['customer:access'])->plainTextToken;
    $zone = DeliveryZone::query()->where('name', 'Mokola')->firstOrFail();
    $zone->update(['is_active' => false]);

    $this->withToken($token)
        ->postJson('/api/v1/customer/addresses', deliveryAddressPayload(['delivery_zone' => 'Mokola']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['delivery_zone']);

    $this->postJson('/api/v1/delivery-fee', ['delivery_zone' => 'Mokola'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['delivery_zone']);

    $this->postJson('/api/v1/delivery-fee', ['delivery_zone_id' => $zone->id])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['delivery_zone']);

    $this->withToken($token)
        ->postJson('/api/v1/customer/addresses', deliveryAddressPayload(['delivery_zone' => 'Bodija']))
        ->assertCreated()
        ->assertJsonPath('address.delivery_zone', 'Bodija');

    $this->get('/checkout')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Checkout')
            ->has('deliveryZones', 7)
            ->where('deliveryZones.0.name', 'Bodija')
            ->where('deliveryZones.0.fee_kobo', 150000));
});

test('checkout fee is calculated from current configuration without rewriting captured fee snapshots', function () {
    $zone = DeliveryZone::query()->where('name', 'Akobo')->firstOrFail();
    $quote = app(CalculateDeliveryFee::class)->handle($zone->id);

    expect($quote['fee_kobo'])->toBe(200000);
    expect($quote['name'])->toBe('Akobo');
    expect($quote['delivery_windows'])->toBe(['ASAP', 'Evening', 'Tomorrow Morning']);

    $zone->update(['fee_kobo' => 235000]);

    $recomputed = app(CalculateDeliveryFee::class)->handle($zone->id);
    expect($recomputed['fee_kobo'])->toBe(235000);
    expect($quote['fee_kobo'])->toBe(200000);

    $this->postJson('/api/v1/delivery-fee', ['delivery_zone' => 'Akobo'])
        ->assertOk()
        ->assertJsonPath('fee_kobo', 235000)
        ->assertJsonPath('fee_formatted', '₦2,350.00');
});
