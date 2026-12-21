<?php

use App\Models\User;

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
