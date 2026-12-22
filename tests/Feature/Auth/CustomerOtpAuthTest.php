<?php

use App\Enums\AccountType;
use App\Models\CustomerOtpCode;
use App\Models\User;
use App\Notifications\CustomerOtpNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

test('customer can request and verify otp to receive an api token', function () {
    config()->set('services.whatsapp.otp_mode', 'auto');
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
    config()->set('services.whatsapp.otp_mode', 'auto');
    config()->set('services.whatsapp.access_token', 'test-token');
    config()->set('services.whatsapp.phone_number_id', '123456789');
    config()->set('services.whatsapp.otp_template', 'otp_auth');
    config()->set('services.whatsapp.otp_template_language', 'en');
    config()->set('services.whatsapp.otp_template_has_url_button', false);
    config()->set('services.whatsapp.log_audit_notification', true);

    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
    ]);

    $this->postJson('/api/v1/auth/customer/otp/request', [
        'phone' => '08012345678',
    ])->assertOk();

    Http::assertSent(function ($request) {
        return str_contains($request->url(), '/123456789/messages')
            && $request['messaging_product'] === 'whatsapp'
            && $request['to'] === '2348012345678';
    });

    $notification = DB::table('notifications')->first();
    expect($notification)->not->toBeNull();

    $payload = json_decode($notification->data, true);
    expect($payload)->not->toHaveKey('code');
    expect($notification->data)->not->toContain('"code"');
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

test('api otp request returns 503 and records failure when whatsapp delivery fails', function () {
    config()->set('services.whatsapp.otp_mode', 'auto');
    config()->set('services.whatsapp.access_token', 'test-token');
    config()->set('services.whatsapp.phone_number_id', '123456789');
    config()->set('services.whatsapp.otp_template', 'otp_auth');
    config()->set('services.whatsapp.otp_template_language', 'en');
    config()->set('services.whatsapp.otp_template_has_url_button', false);
    config()->set('services.whatsapp.log_audit_notification', true);

    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'error' => [
                'message' => 'Authentication Error',
                'type' => 'OAuthException',
                'code' => 190,
                'error_subcode' => 463,
            ],
        ], 401),
    ]);

    $response = $this->postJson('/api/v1/auth/customer/otp/request', [
        'phone' => '08012345678',
    ]);

    $response->assertStatus(503)->assertJson([
        'message' => 'Unable to send verification code right now. Please try again.',
        'errors' => [],
    ]);

    $this->assertDatabaseMissing('authentication_audits', ['event' => 'customer.otp.requested']);
    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'customer.otp.send_failed',
        'account_type' => 'customer',
        'identifier' => '+2348012345678',
    ]);
    $this->assertDatabaseCount('customer_otp_codes', 0);

    $notification = DB::table('notifications')->first();
    expect($notification)->toBeNull();
});

test('web otp request returns friendly error when whatsapp delivery fails', function () {
    config()->set('services.whatsapp.otp_mode', 'auto');
    config()->set('services.whatsapp.access_token', 'test-token');
    config()->set('services.whatsapp.phone_number_id', '123456789');
    config()->set('services.whatsapp.otp_template', 'otp_auth');
    config()->set('services.whatsapp.otp_template_language', 'en');
    config()->set('services.whatsapp.otp_template_has_url_button', false);
    config()->set('services.whatsapp.log_audit_notification', true);

    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'error' => ['message' => 'Authentication Error', 'code' => 190],
        ], 401),
    ]);

    $response = $this->from('/customer/login')->post('/customer/login/otp', [
        'phone' => '08012345678',
    ]);

    $response->assertRedirect('/customer/login');
    $response->assertSessionHasErrors(['phone']);
    $response->assertSessionMissing('customer_auth_phone');
    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'customer.otp.send_failed',
        'identifier' => '+2348012345678',
    ]);
    $this->assertDatabaseCount('customer_otp_codes', 0);
});

test('local development uses a fixed otp stored hashed without whatsapp delivery', function () {
    $this->app['env'] = 'local';
    Http::preventStrayRequests();

    $this->postJson('/api/v1/auth/customer/otp/request', [
        'phone' => '08012345678',
    ])->assertOk();

    $otp = CustomerOtpCode::query()->where('phone', '+2348012345678')->firstOrFail();
    expect($otp->code_hash)->not->toBe('123456');
    expect(Hash::check('123456', $otp->code_hash))->toBeTrue();

    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'customer.otp.requested',
        'identifier' => '+2348012345678',
        'metadata' => json_encode(['mode' => 'development_fixed_otp']),
    ]);

    $this->postJson('/api/v1/auth/customer/otp/verify', [
        'phone' => '08012345678',
        'code' => '123456',
        'device_name' => 'dev-device',
    ])->assertOk()->assertJsonPath('user.phone', '+2348012345678');
});

test('customer can sign in on the web with the local development otp', function () {
    $this->app['env'] = 'local';
    $this->withSession(['_token' => 'dev-csrf-token']);
    Http::preventStrayRequests();

    $this->from('/customer/login')->post('/customer/login/otp', [
        '_token' => 'dev-csrf-token',
        'phone' => '08012345678',
    ])->assertRedirect(route('customer.login.verify'));

    $this->post('/customer/login/verify', [
        '_token' => 'dev-csrf-token',
        'phone' => '08012345678',
        'code' => '123456',
    ])->assertRedirect(route('account'));

    $this->assertAuthenticated('web');
});

test('development otp is disabled outside local environment', function () {
    $this->app['env'] = 'production';
    config()->set('services.whatsapp.dev_otp', '123456');
    config()->set('services.whatsapp.access_token', 'test-token');
    config()->set('services.whatsapp.phone_number_id', '123456789');
    config()->set('services.whatsapp.log_audit_notification', false);

    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'error' => ['message' => 'Authentication Error', 'code' => 190],
        ], 401),
    ]);

    $this->postJson('/api/v1/auth/customer/otp/request', [
        'phone' => '08012345678',
    ])->assertStatus(503);

    $this->assertDatabaseCount('customer_otp_codes', 0);
    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'customer.otp.send_failed',
        'identifier' => '+2348012345678',
    ]);
});

test('blank dev otp restores whatsapp delivery in local', function () {
    $this->app['env'] = 'local';
    config()->set('services.whatsapp.dev_otp', '');
    config()->set('services.whatsapp.access_token', 'test-token');
    config()->set('services.whatsapp.phone_number_id', '123456789');
    config()->set('services.whatsapp.log_audit_notification', false);

    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
    ]);

    $this->postJson('/api/v1/auth/customer/otp/request', [
        'phone' => '08012345678',
    ])->assertOk();

    $otp = CustomerOtpCode::query()->where('phone', '+2348012345678')->firstOrFail();
    expect(Hash::check('123456', $otp->code_hash))->toBeFalse();
});

test('fixed otp mode defers live whatsapp delivery in local', function () {
    $this->app['env'] = 'local';
    config()->set('services.whatsapp.otp_mode', 'fixed');
    config()->set('services.whatsapp.dev_otp', '123456');
    config()->set('services.whatsapp.access_token', 'test-token');
    config()->set('services.whatsapp.phone_number_id', '123456789');
    Http::preventStrayRequests();

    $this->postJson('/api/v1/auth/customer/otp/request', [
        'phone' => '08012345678',
    ])->assertOk();

    $otp = CustomerOtpCode::query()->where('phone', '+2348012345678')->firstOrFail();
    expect(Hash::check('123456', $otp->code_hash))->toBeTrue();
    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'customer.otp.requested',
        'identifier' => '+2348012345678',
        'metadata' => json_encode(['mode' => 'development_fixed_otp']),
    ]);
});

test('fixed otp mode is disabled outside local and testing environments', function () {
    $this->app['env'] = 'production';
    config()->set('services.whatsapp.otp_mode', 'fixed');
    config()->set('services.whatsapp.dev_otp', '123456');
    config()->set('services.whatsapp.access_token', 'test-token');
    config()->set('services.whatsapp.phone_number_id', '123456789');
    config()->set('services.whatsapp.log_audit_notification', false);

    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'error' => ['message' => 'Authentication Error', 'code' => 190],
        ], 401),
    ]);

    $this->postJson('/api/v1/auth/customer/otp/request', [
        'phone' => '08012345678',
    ])->assertStatus(503);

    $this->assertDatabaseCount('customer_otp_codes', 0);
    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'customer.otp.send_failed',
        'identifier' => '+2348012345678',
    ]);
});

test('live otp mode forces whatsapp delivery even when a dev otp is configured', function () {
    $this->app['env'] = 'local';
    config()->set('services.whatsapp.otp_mode', 'live');
    config()->set('services.whatsapp.dev_otp', '123456');
    config()->set('services.whatsapp.access_token', 'test-token');
    config()->set('services.whatsapp.phone_number_id', '123456789');
    config()->set('services.whatsapp.log_audit_notification', false);

    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
    ]);

    $this->postJson('/api/v1/auth/customer/otp/request', [
        'phone' => '08012345678',
    ])->assertOk();

    $otp = CustomerOtpCode::query()->where('phone', '+2348012345678')->firstOrFail();
    expect(Hash::check('123456', $otp->code_hash))->toBeFalse();
    Http::assertSentCount(1);
});
