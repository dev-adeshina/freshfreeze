<?php

use App\Domains\Customer\Exceptions\AddressNotOwnedException;
use App\Domains\Customer\Queries\ResolveCustomerAddressForCheckout;
use App\Domains\Customer\Support\DeliveryZones;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function customerToken(User $customer): string
{
    return $customer->createToken('test-device', ['customer:access'])->plainTextToken;
}

/**
 * @return array<string, string|bool>
 */
function addressPayload(array $overrides = []): array
{
    return [
        'label' => 'Home',
        'street' => '12 Awolowo Avenue',
        'city' => 'Ibadan',
        'state' => 'Oyo',
        'delivery_zone' => 'Bodija',
        'landmark' => null,
        'notes' => null,
        ...$overrides,
    ];
}

test('authenticated customer can view and update their own profile', function () {
    $customer = User::factory()->customer()->create([
        'name' => null,
        'email' => null,
    ]);

    $this->withToken(customerToken($customer))
        ->getJson('/api/v1/customer/profile')
        ->assertOk()
        ->assertJsonPath('profile.id', $customer->id)
        ->assertJsonPath('profile.phone', $customer->phone)
        ->assertJsonPath('profile.name', null)
        ->assertJsonPath('profile.email', null)
        ->assertJsonPath('profile.default_address_id', null)
        ->assertJsonPath('addresses', []);

    $this->withToken(customerToken($customer))
        ->putJson('/api/v1/customer/profile', [
            'name' => 'Amina Ogunleye',
            'email' => 'Amina@Example.com',
            'phone' => '+2348099999999',
            'phone_verified_at' => null,
        ])
        ->assertOk()
        ->assertJsonPath('profile.name', 'Amina Ogunleye')
        ->assertJsonPath('profile.email', 'amina@example.com')
        ->assertJsonPath('profile.email_verified_at', null)
        ->assertJsonPath('profile.phone', $customer->phone);

    $this->assertDatabaseHas('users', [
        'id' => $customer->id,
        'name' => 'Amina Ogunleye',
        'email' => 'amina@example.com',
        'phone' => $customer->phone,
    ]);

    $customer->forceFill(['email_verified_at' => now()])->save();

    $this->withToken(customerToken($customer))
        ->putJson('/api/v1/customer/profile', [
            'name' => 'Amina O.',
            'email' => 'amina@example.com',
        ])
        ->assertOk()
        ->assertJsonPath('profile.name', 'Amina O.')
        ->assertJsonPath('profile.email_verified_at', $customer->fresh()->email_verified_at?->toIso8601String());
});

test('customer profile requires a name and a unique optional email', function (array $payload, string $field) {
    $customer = User::factory()->customer()->create(['name' => null, 'email' => null]);
    User::factory()->staff()->create(['email' => 'taken@example.com']);

    $this->withToken(customerToken($customer))
        ->putJson('/api/v1/customer/profile', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors([$field]);
})->with([
    'blank name' => [['name' => '   ', 'email' => null], 'name'],
    'invalid email' => [['name' => 'Amina', 'email' => 'not-an-email'], 'email'],
    'duplicate email' => [['name' => 'Amina', 'email' => 'taken@example.com'], 'email'],
]);

test('customer profile endpoints reject unauthenticated and wrong-context requests', function () {
    $customer = User::factory()->customer()->create(['name' => 'Amina']);
    $staff = User::factory()->staff()->create();

    $this->getJson('/api/v1/customer/profile')->assertUnauthorized();
    $this->putJson('/api/v1/customer/profile', ['name' => 'Changed'])->assertUnauthorized();

    $this->withToken($staff->createToken('staff-device', ['customer:access'])->plainTextToken)
        ->getJson('/api/v1/customer/profile')
        ->assertForbidden();

    $this->withToken($customer->createToken('restricted', [])->plainTextToken)
        ->getJson('/api/v1/customer/profile')
        ->assertForbidden();
});

test('customer can create view update and delete their own addresses with one default', function () {
    $customer = User::factory()->customer()->create(['name' => 'Amina']);
    $token = customerToken($customer);

    $first = $this->withToken($token)
        ->postJson('/api/v1/customer/addresses', addressPayload(['label' => 'Home']))
        ->assertCreated()
        ->assertJsonPath('address.is_default', true)
        ->assertJsonPath('address.label', 'Home')
        ->json('address');

    $second = $this->withToken($token)
        ->postJson('/api/v1/customer/addresses', addressPayload([
            'label' => 'Work',
            'delivery_zone' => 'Akobo',
            'is_default' => true,
        ]))
        ->assertCreated()
        ->assertJsonPath('address.is_default', true)
        ->json('address');

    expect($this->withToken($token)->getJson('/api/v1/customer/addresses')->json('addresses'))
        ->toHaveCount(2);
    expect($customer->addresses()->where('is_default', true)->count())->toBe(1);

    $this->assertDatabaseHas('customer_addresses', ['id' => $first['id'], 'is_default' => false]);
    $this->assertDatabaseHas('customer_addresses', ['id' => $second['id'], 'is_default' => true]);

    $this->withToken($token)
        ->getJson('/api/v1/customer/addresses/'.$first['id'])
        ->assertOk()
        ->assertJsonPath('address.street', '12 Awolowo Avenue');

    $this->withToken($token)
        ->putJson('/api/v1/customer/addresses/'.$second['id'], addressPayload([
            'label' => 'Work',
            'is_default' => false,
        ]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['is_default']);

    $this->withToken($token)
        ->putJson('/api/v1/customer/addresses/'.$first['id'], addressPayload([
            'label' => 'Home',
            'street' => '14 Awolowo Avenue',
            'is_default' => true,
        ]))
        ->assertOk()
        ->assertJsonPath('address.street', '14 Awolowo Avenue')
        ->assertJsonPath('address.is_default', true);

    $this->assertDatabaseHas('customer_addresses', ['id' => $second['id'], 'is_default' => false]);

    $this->withToken($token)
        ->deleteJson('/api/v1/customer/addresses/'.$first['id'])
        ->assertOk()
        ->assertJson(['message' => 'Address deleted.']);

    $this->assertDatabaseHas('customer_addresses', ['id' => $second['id'], 'is_default' => true]);

    $this->withToken($token)
        ->postJson('/api/v1/customer/addresses/'.$second['id'].'/default')
        ->assertOk()
        ->assertJsonPath('address.is_default', true);

    $this->withToken($token)
        ->deleteJson('/api/v1/customer/addresses/'.$second['id'])
        ->assertOk();

    expect($customer->addresses()->count())->toBe(0);
});

test('address validation rejects incomplete and malformed address data', function () {
    $customer = User::factory()->customer()->create();
    $token = customerToken($customer);

    $this->withToken($token)
        ->postJson('/api/v1/customer/addresses', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['label', 'street', 'city', 'state', 'delivery_zone']);

    $this->withToken($token)
        ->postJson('/api/v1/customer/addresses', addressPayload(['delivery_zone' => 'Lagos']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['delivery_zone']);

    $this->withToken($token)
        ->postJson('/api/v1/customer/addresses', addressPayload(['is_default' => 'maybe']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['is_default']);

    $this->withToken($token)
        ->getJson('/api/v1/customer/addresses/not-a-number')
        ->assertNotFound();
});

test('customer cannot read update delete or default another customers address', function () {
    $owner = User::factory()->customer()->create();
    $other = User::factory()->customer()->create();
    $address = $owner->addresses()->create(addressPayload(['is_default' => true]));
    $otherToken = customerToken($other);

    $this->withToken($otherToken)
        ->getJson('/api/v1/customer/addresses/'.$address->id)
        ->assertNotFound();

    $this->withToken($otherToken)
        ->putJson('/api/v1/customer/addresses/'.$address->id, addressPayload())
        ->assertNotFound();

    $this->withToken($otherToken)
        ->postJson('/api/v1/customer/addresses/'.$address->id.'/default')
        ->assertNotFound();

    $this->withToken($otherToken)
        ->deleteJson('/api/v1/customer/addresses/'.$address->id)
        ->assertNotFound();

    $this->assertDatabaseHas('customer_addresses', [
        'id' => $address->id,
        'user_id' => $owner->id,
        'label' => 'Home',
        'is_default' => true,
    ]);
});

test('checkout address resolver uses the default address and enforces ownership', function () {
    $customer = User::factory()->customer()->create();
    $other = User::factory()->customer()->create();
    $default = $customer->addresses()->create(addressPayload(['label' => 'Home', 'is_default' => true]));
    $second = $customer->addresses()->create(addressPayload(['label' => 'Work']));
    $foreign = $other->addresses()->create(addressPayload(['label' => 'Other', 'is_default' => true]));

    $resolver = app(ResolveCustomerAddressForCheckout::class);

    expect($resolver->handle($customer)?->id)->toBe($default->id);
    expect($resolver->handle($customer, $second->id)?->id)->toBe($second->id);

    expect($resolver->handle($other)?->id)->toBe($foreign->id);
    expect(fn () => $resolver->handle($customer, $foreign->id))->toThrow(AddressNotOwnedException::class);
    expect(fn () => $resolver->handle($customer, 999999))->toThrow(AddressNotOwnedException::class);
});

test('web account page shows live data for signed-in customers', function () {
    $customer = User::factory()->customer()->create(['name' => 'Amina Ogunleye']);
    $address = $customer->addresses()->create(addressPayload(['is_default' => true]));

    $this->actingAs($customer, 'web')
        ->get('/account')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Profile')
            ->where('profile.id', $customer->id)
            ->where('profile.name', 'Amina Ogunleye')
            ->where('profile.default_address_id', $address->id)
            ->has('addresses', 1)
            ->has('deliveryZones', count(DeliveryZones::all())));
});

test('web account page preserves the guest prototype view', function () {
    $this->get('/profile')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Profile')
            ->where('profile', null)
            ->has('deliveryZones', count(DeliveryZones::all())));
});

test('signed-in customer can manage profile and addresses through the web interface', function () {
    $customer = User::factory()->customer()->create(['name' => null, 'email' => null]);

    $this->actingAs($customer, 'web')
        ->put('/customer/profile', ['name' => 'Amina', 'email' => 'amina@example.com'])
        ->assertRedirect()
        ->assertSessionHas('status', 'Profile updated.');

    expect($customer->fresh()->name)->toBe('Amina');
    expect($customer->fresh()->email)->toBe('amina@example.com');

    $this->actingAs($customer, 'web')
        ->post('/customer/addresses', addressPayload(['label' => 'Home']))
        ->assertRedirect()
        ->assertSessionHas('status', 'Address saved.');

    $address = $customer->addresses()->firstOrFail();
    expect($address->is_default)->toBeTrue();

    $second = $customer->addresses()->create(addressPayload(['label' => 'Work']));

    $this->actingAs($customer, 'web')
        ->post('/customer/addresses/'.$second->id.'/default')
        ->assertRedirect()
        ->assertSessionHas('status', 'Default address updated.');

    $this->assertDatabaseHas('customer_addresses', ['id' => $second->id, 'is_default' => true]);
    $this->assertDatabaseHas('customer_addresses', ['id' => $address->id, 'is_default' => false]);

    $this->actingAs($customer, 'web')
        ->put('/customer/addresses/'.$second->id, addressPayload(['label' => 'Work', 'street' => '8 Ring Road', 'is_default' => true]))
        ->assertRedirect()
        ->assertSessionHas('status', 'Address updated.');

    $this->assertDatabaseHas('customer_addresses', ['id' => $second->id, 'street' => '8 Ring Road']);

    $this->actingAs($customer, 'web')
        ->delete('/customer/addresses/'.$second->id)
        ->assertRedirect()
        ->assertSessionHas('status', 'Address deleted.');

    $this->assertDatabaseHas('customer_addresses', ['id' => $address->id, 'is_default' => true]);
});

test('web customer routes deny guests staff and foreign addresses', function () {
    $owner = User::factory()->customer()->create();
    $other = User::factory()->customer()->create();
    $staff = User::factory()->staff()->create();
    $address = $owner->addresses()->create(addressPayload(['is_default' => true]));

    $this->put('/customer/profile', ['name' => 'Intruder'])
        ->assertRedirect(route('home'));

    $this->actingAs($staff, 'web')
        ->put('/customer/profile', ['name' => 'Staff'])
        ->assertForbidden();

    $this->actingAs($other, 'web')
        ->delete('/customer/addresses/'.$address->id)
        ->assertNotFound();

    $this->actingAs($other, 'web')
        ->post('/customer/addresses/'.$address->id.'/default')
        ->assertNotFound();

    $this->assertDatabaseHas('customer_addresses', ['id' => $address->id, 'user_id' => $owner->id]);
});
