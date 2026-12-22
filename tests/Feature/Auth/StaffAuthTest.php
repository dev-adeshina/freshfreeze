<?php

use App\Enums\AccountType;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('local development admin login provisions staff with a hashed password', function () {
    $this->app['env'] = 'local';
    $this->withSession(['_token' => 'dev-csrf-token']);

    $this->get('/admin/login')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/SignIn')
            ->where('devLogin.email', 'admin@freshfreeze.test')
            ->where('devLogin.password', 'password'));

    $this->post('/admin/login', [
        '_token' => 'dev-csrf-token',
        'email' => 'admin@freshfreeze.test',
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));

    $admin = User::query()->where('email', 'admin@freshfreeze.test')->firstOrFail();
    expect($admin->account_type)->toBe(AccountType::Staff);
    expect($admin->is_active)->toBeTrue();
    expect($admin->password)->not->toBe('password');
    expect(Hash::check('password', (string) $admin->password))->toBeTrue();
    $this->assertAuthenticatedAs($admin, 'staff');

    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'staff.login.succeeded',
        'user_id' => $admin->id,
        'identifier' => 'admin@freshfreeze.test',
        'metadata' => json_encode(['mode' => 'development_default_admin']),
    ]);
});

test('local development admin login is disabled outside local environment', function () {
    $this->app['env'] = 'production';
    $this->withSession(['_token' => 'dev-csrf-token']);

    $this->from('/admin/login')->post('/admin/login', [
        '_token' => 'dev-csrf-token',
        'email' => 'admin@freshfreeze.test',
        'password' => 'password',
    ])->assertRedirect('/admin/login')->assertSessionHasErrors(['email']);

    $this->assertGuest('staff');
    $this->assertDatabaseMissing('users', ['email' => 'admin@freshfreeze.test']);
    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'staff.login.failed',
        'identifier' => 'admin@freshfreeze.test',
    ]);
    $this->get('/admin/login')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/SignIn')->where('devLogin', null));
});

test('development admin login does not elevate a customer or inactive staff account', function () {
    $this->app['env'] = 'local';
    $this->withSession(['_token' => 'dev-csrf-token']);

    $customer = User::factory()->customer()->create(['email' => 'admin@freshfreeze.test']);

    $this->from('/admin/login')->post('/admin/login', [
        '_token' => 'dev-csrf-token',
        'email' => 'admin@freshfreeze.test',
        'password' => 'password',
    ])->assertSessionHasErrors(['email']);

    $this->assertGuest('staff');
    expect($customer->fresh()->account_type)->toBe(AccountType::Customer);

    $customer->forceFill(['account_type' => AccountType::Staff, 'is_active' => false])->save();

    $this->from('/admin/login')->post('/admin/login', [
        '_token' => 'dev-csrf-token',
        'email' => 'admin@freshfreeze.test',
        'password' => 'password',
    ])->assertSessionHasErrors(['email']);

    $this->assertGuest('staff');
    expect($customer->fresh()->is_active)->toBeFalse();
});

test('staff can sign in and sign out through staff context', function () {
    $staff = User::factory()->staff()->create([
        'email' => 'staff@example.com',
    ]);

    $response = $this->post('/admin/login', [
        'email' => 'staff@example.com',
        'password' => 'password',
    ]);

    $response->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($staff, 'staff');

    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'staff.login.succeeded',
        'account_type' => 'staff',
        'user_id' => $staff->id,
    ]);

    $logout = $this->post('/admin/logout');

    $logout->assertRedirect(route('admin.login'));
    $this->assertGuest('staff');
});

test('customer cannot authenticate into staff context', function () {
    $customer = User::factory()->customer()->create([
        'email' => 'customer@example.com',
        'phone' => '+2348012345678',
        'password' => bcrypt('password'),
    ]);

    $response = $this->from('/admin/login')->post('/admin/login', [
        'email' => 'customer@example.com',
        'password' => 'password',
    ]);

    $response->assertRedirect('/admin/login');
    $response->assertSessionHasErrors(['email']);
    $this->assertGuest('staff');

    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'staff.login.failed',
        'identifier' => 'customer@example.com',
    ]);
});

test('staff dashboard requires authenticated staff', function () {
    $this->get('/admin')
        ->assertRedirect(route('admin.login'));

    $customer = User::factory()->customer()->create();

    $this->actingAs($customer)
        ->get('/admin')
        ->assertRedirect(route('admin.login'));
});
