<?php

use App\Enums\AccountType;
use App\Models\CustomerOtpCode;
use App\Models\User;
use App\Notifications\CustomerOtpNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

test('customer can request and verify otp to receive an api token', function () {
    Notification::fake();

    $response = $this->postJson('/api/v1/auth/customer/otp/request', [
        'phone' => '08012345678',
    ]);

    $response->assertOk()->assertJson([
        'message' => 'If the phone number is eligible, a verification code has been sent.',
    ]);

    $user = User::query()->where('phone', '+2348012345678')->first();
    expect($user)->not->toBeNull();
    expect($user->account_type)->toBe(AccountType::Customer);

    $otp = CustomerOtpCode::query()->where('phone', '+2348012345678')->first();
    expect($otp)->not->toBeNull();

    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'customer.otp.requested',
        'account_type' => 'customer',
        'identifier' => '+2348012345678',
    ]);

    Notification::assertSentTo($user, CustomerOtpNotification::class);

    $otp->forceFill(['code_hash' => Hash::make('123456')])->save();

    $verify = $this->postJson('/api/v1/auth/customer/otp/verify', [
        'phone' => '+2348012345678',
        'code' => '123456',
        'device_name' => 'android-test',
    ]);

    $verify->assertOk()
        ->assertJsonPath('user.phone', '+2348012345678')
        ->assertJsonPath('user.account_type', 'customer')
        ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'phone', 'account_type']]);

    $this->assertDatabaseCount('personal_access_tokens', 1);
    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'customer.otp.verified',
        'identifier' => '+2348012345678',
    ]);
});

test('customer otp verification fails with invalid code', function () {
    CustomerOtpCode::query()->create([
        'phone' => '+2348012345678',
        'code_hash' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(10),
        'attempts' => 0,
    ]);

    $response = $this->postJson('/api/v1/auth/customer/otp/verify', [
        'phone' => '+2348012345678',
        'code' => '999999',
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors(['code']);
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('staff phone cannot use customer otp sign-in', function () {
    Notification::fake();

    $staff = User::factory()->staff()->create([
        'phone' => '+2348012345678',
    ]);

    $this->postJson('/api/v1/auth/customer/otp/request', [
        'phone' => '+2348012345678',
    ])->assertOk();

    Notification::assertNotSentTo($staff, CustomerOtpNotification::class);
    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'customer.otp.denied',
        'identifier' => '+2348012345678',
        'user_id' => $staff->id,
    ]);
});

test('otp code is rejected after the maximum number of failed attempts', function () {
    CustomerOtpCode::query()->create([
        'phone' => '+2348012345678',
        'code_hash' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(10),
        'attempts' => 5,
    ]);

    $response = $this->postJson('/api/v1/auth/customer/otp/verify', [
        'phone' => '+2348012345678',
        'code' => '123456',
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors(['code']);
    $this->assertDatabaseCount('personal_access_tokens', 0);
    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'customer.otp.failed',
        'account_type' => 'customer',
        'identifier' => '+2348012345678',
    ]);
});

test('otp notification payload does not contain the verification code', function () {
    $this->postJson('/api/v1/auth/customer/otp/request', [
        'phone' => '08012345678',
    ])->assertOk();

    $notification = DB::table('notifications')->first();
    expect($notification)->not->toBeNull();

    $payload = json_decode($notification->data, true);
    expect($payload)->not->toHaveKey('code');
    expect($notification->data)->not->toContain('code_hash');
});

test('customer token can access customer endpoint and logout revokes token', function () {
    $customer = User::factory()->customer()->create([
        'phone' => '+2348012345678',
    ]);

    $token = $customer->createToken('test-device', ['customer:access'])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/auth/customer/me')
        ->assertOk()
        ->assertJsonPath('user.phone', '+2348012345678');

    $this->withToken($token)
        ->postJson('/api/v1/auth/customer/logout')
        ->assertOk()
        ->assertJson(['message' => 'Signed out.']);

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('staff cannot use customer api context and unauthenticated api receives 401', function () {
    $staff = User::factory()->staff()->create();

    $token = $staff->createToken('staff-device')->plainTextToken;

    $this->getJson('/api/v1/auth/customer/me')
        ->assertStatus(401)
        ->assertJson(['message' => 'Unauthenticated.', 'errors' => []]);

    $this->withToken($token)
        ->getJson('/api/v1/auth/customer/me')
        ->assertStatus(403)
        ->assertJson(['message' => 'This action is unauthorized.', 'errors' => []]);
});
