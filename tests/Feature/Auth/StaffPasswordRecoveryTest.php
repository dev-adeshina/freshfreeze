<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('staff can request and complete password reset', function () {
    Notification::fake();

    $staff = User::factory()->staff()->create([
        'email' => 'staff@example.com',
    ]);

    $this->from('/admin/forgot-password')
        ->post('/admin/forgot-password', ['email' => 'staff@example.com'])
        ->assertSessionHas('status');

    Notification::assertSentTo($staff, ResetPassword::class);

    $token = Password::broker('staff')->createToken($staff);

    $this->post('/admin/reset-password', [
        'token' => $token,
        'email' => 'staff@example.com',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect(route('admin.login'));

    expect(Hash::check('new-password', $staff->fresh()->password))->toBeTrue();
    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'staff.password_reset',
        'user_id' => $staff->id,
    ]);
});

test('customer email cannot use staff password recovery', function () {
    Notification::fake();

    $customer = User::factory()->customer()->create([
        'email' => 'customer@example.com',
    ]);

    $this->from('/admin/forgot-password')
        ->post('/admin/forgot-password', ['email' => 'customer@example.com'])
        ->assertSessionHas('status');

    Notification::assertNotSentTo($customer, ResetPassword::class);
    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'staff.password_reset_link_denied',
        'identifier' => 'customer@example.com',
    ]);

    $token = Password::broker('staff')->createToken($customer);

    $this->from('/admin/reset-password/'.$token)
        ->post('/admin/reset-password', [
            'token' => $token,
            'email' => 'customer@example.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasErrors(['email']);
});

test('inactive staff cannot reset password through staff recovery', function () {
    Notification::fake();

    $staff = User::factory()->staff()->inactive()->create([
        'email' => 'inactive@example.com',
    ]);

    $this->from('/admin/forgot-password')
        ->post('/admin/forgot-password', ['email' => 'inactive@example.com'])
        ->assertSessionHas('status');

    Notification::assertNotSentTo($staff, ResetPassword::class);

    $token = Password::broker('staff')->createToken($staff);

    $this->post('/admin/reset-password', [
        'token' => $token,
        'email' => 'inactive@example.com',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasErrors(['email']);
});
