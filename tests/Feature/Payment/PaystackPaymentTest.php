<?php

use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Payment\Actions\VerifyPaystackPayment;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Models\PaymentTransactionAudit;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config()->set('payments.active_gateway', PaymentProvider::BankTransfer->value);
    config()->set('payments.paystack.secret_key', 'sk_test_unit_key');
    config()->set('payments.paystack.public_key', 'pk_test_unit_key');
    config()->set('payments.paystack.webhook_secret', 'whsec_unit_secret');
    config()->set('payments.paystack.base_url', 'https://api.paystack.co');
    config()->set('payments.paystack.callback_url', null);
    config()->set('payments.paystack.fallback_email', 'payments@freshfreeze.test');
});

function paystackTestOrder(User $customer): Order
{
    return Order::factory()->create([
        'customer_id' => $customer->id,
        'total_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => OrderStatus::PendingPayment,
    ]);
}

function paystackVerifyResponse(PaymentTransaction $transaction, string $status = 'success', array $overrides = []): array
{
    return array_merge([
        'status' => true,
        'message' => 'Verification successful',
        'data' => [
            'id' => 998877,
            'status' => $status,
            'reference' => $transaction->provider_reference,
            'amount' => (int) $transaction->amount_kobo,
            'currency' => $transaction->currency,
            'gateway_response' => $status === 'success' ? 'Successful' : 'Payment declined',
            'paid_at' => '2026-12-23T12:00:00.000Z',
        ],
    ], $overrides);
}

function paystackSignedWebhook(string $payload): array
{
    return ['X-Paystack-Signature' => hash_hmac('sha512', $payload, (string) config('payments.paystack.webhook_secret'))];
}

test('web paystack initiation uses server-generated amount reference and approved callback and is idempotent', function () {
    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'message' => 'Authorization URL created',
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/test-auth-url',
                'access_code' => 'access_test_code',
                'reference' => 'FFPS-IGNORED',
            ],
        ], 200),
    ]);

    $customer = User::factory()->customer()->create();
    $order = paystackTestOrder($customer);

    $this->actingAs($customer, 'web')
        ->withHeader('X-Inertia', 'true')
        ->post(route('orders.payments.paystack.store', $order), [
            'idempotency_key' => 'ps-init-1',
            'amount' => 100,
            'reference' => 'customer-chosen-reference',
        ])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'https://checkout.paystack.com/test-auth-url');

    $transaction = PaymentTransaction::query()->firstOrFail();

    Http::assertSent(function ($request) use ($order, $transaction): bool {
        $body = $request->data();

        return $request->url() === 'https://api.paystack.co/transaction/initialize'
            && $request->hasHeader('Authorization', 'Bearer sk_test_unit_key')
            && $body['amount'] === 1450000
            && $body['currency'] === 'NGN'
            && str_starts_with($body['reference'], 'FFPS'.$order->id)
            && $body['reference'] !== 'customer-chosen-reference'
            && $body['callback_url'] === route('payments.paystack.callback')
            && filter_var($body['email'], FILTER_VALIDATE_EMAIL) !== false
            && $body['email'] === config('payments.paystack.fallback_email')
            && $body['metadata']['order_id'] === $order->id
            && $body['metadata']['payment_transaction_id'] === $transaction->id;
    });
    expect($transaction->provider)->toBe(PaymentProvider::Paystack)
        ->and($transaction->status)->toBe(PaymentStatus::Pending)
        ->and($transaction->amount_kobo)->toBe(1450000)
        ->and($transaction->provider_reference)->toStartWith('FFPS'.$order->id)
        ->and($transaction->instructions['authorization_url'])->toBe('https://checkout.paystack.com/test-auth-url');

    $this->actingAs($customer, 'web')
        ->withHeader('X-Inertia', 'true')
        ->post(route('orders.payments.paystack.store', $order), ['idempotency_key' => 'ps-init-1'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'https://checkout.paystack.com/test-auth-url');

    expect(PaymentTransaction::query()->count())->toBe(1);
    Http::assertSentCount(1);
});

test('api paystack initiation returns authorization url and safe payment summary', function () {
    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/api-auth-url',
                'access_code' => 'access_api_code',
            ],
        ], 200),
    ]);

    $customer = User::factory()->customer()->create();
    $order = paystackTestOrder($customer);
    $token = $customer->createToken('paystack-device', ['customer:access'])->plainTextToken;

    $response = $this->withToken($token)
        ->postJson("/api/v1/customer/orders/{$order->id}/payments/paystack", ['idempotency_key' => 'ps-api-1'])
        ->assertCreated()
        ->assertJsonPath('authorization_url', 'https://checkout.paystack.com/api-auth-url')
        ->assertJsonPath('payment.provider', 'paystack')
        ->assertJsonPath('payment.status', 'pending')
        ->assertJsonPath('payment.amount_kobo', 1450000);

    $transaction = PaymentTransaction::query()->findOrFail($response->json('payment.id'));
    expect($transaction->customer_id)->toBe($customer->id);
});

test('paystack callback verifies server-to-server before marking success without changing order state', function () {
    $customer = User::factory()->customer()->create();
    $order = paystackTestOrder($customer);
    $transaction = PaymentTransaction::factory()->paystack()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'provider' => PaymentProvider::Paystack,
        'provider_reference' => 'FFPS'.$order->id.'ABCD1234',
        'idempotency_key' => 'ps-callback-1',
        'amount_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
        'instructions' => ['authorization_url' => 'https://checkout.paystack.com/callback-test'],
    ]);

    Http::fake([
        'https://api.paystack.co/transaction/verify/*' => Http::response(
            paystackVerifyResponse($transaction),
            200,
        ),
    ]);

    $this->get(route('payments.paystack.callback', ['reference' => $transaction->provider_reference]))
        ->assertRedirect(route('confirmation', ['order' => $order->order_number]));

    Http::assertSent(fn ($request): bool => str_starts_with($request->url(), 'https://api.paystack.co/transaction/verify/')
        && $request->hasHeader('Authorization', 'Bearer sk_test_unit_key'));

    $transaction->refresh();
    expect($transaction->status)->toBe(PaymentStatus::Success)
        ->and($transaction->verified_at)->not->toBeNull()
        ->and($order->refresh()->status)->toBe(OrderStatus::PendingPayment);

    expect(PaymentTransactionAudit::query()
        ->where('payment_transaction_id', $transaction->id)
        ->where('event', 'gateway_verified')
        ->count())->toBe(1);

    $this->get(route('payments.paystack.callback', ['reference' => $transaction->provider_reference]))
        ->assertRedirect(route('confirmation', ['order' => $order->order_number]));

    expect(PaymentTransactionAudit::query()
        ->where('payment_transaction_id', $transaction->id)
        ->where('event', 'gateway_verified')
        ->count())->toBe(1);
});

test('paystack verification rejects unverified or mismatched provider evidence', function () {
    $customer = User::factory()->customer()->create();
    $order = paystackTestOrder($customer);
    $transaction = PaymentTransaction::factory()->paystack()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'provider' => PaymentProvider::Paystack,
        'provider_reference' => 'FFPS'.$order->id.'MISMATCH1',
        'amount_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
    ]);

    Http::fake([
        'https://api.paystack.co/transaction/verify/*' => Http::response(
            paystackVerifyResponse($transaction, 'success', ['data' => array_merge(
                paystackVerifyResponse($transaction)['data'],
                ['amount' => 100],
            )]),
            200,
        ),
    ]);

    app(VerifyPaystackPayment::class)->handle($transaction);

    expect($transaction->refresh()->status)->toBe(PaymentStatus::Pending);
    expect(PaymentTransactionAudit::query()
        ->where('payment_transaction_id', $transaction->id)
        ->where('event', 'gateway_checked')
        ->count())->toBe(1);
});

test('paystack failed and abandoned states map to internal failed status', function () {
    $customer = User::factory()->customer()->create();
    $order = paystackTestOrder($customer);
    $transaction = PaymentTransaction::factory()->paystack()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'provider' => PaymentProvider::Paystack,
        'provider_reference' => 'FFPS'.$order->id.'FAILED01',
        'amount_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
    ]);

    Http::fake([
        'https://api.paystack.co/transaction/verify/*' => Http::response(
            paystackVerifyResponse($transaction, 'abandoned'),
            200,
        ),
    ]);

    $this->actingAs($customer, 'web')
        ->post(route('payments.verify', $transaction))
        ->assertRedirect(route('confirmation', ['order' => $order->order_number]));

    $transaction->refresh();
    expect($transaction->status)->toBe(PaymentStatus::Failed)
        ->and($transaction->failure_reason)->toBe('Payment declined')
        ->and($order->refresh()->status)->toBe(OrderStatus::PendingPayment);
    expect(PaymentTransactionAudit::query()
        ->where('payment_transaction_id', $transaction->id)
        ->where('event', 'gateway_failed')
        ->count())->toBe(1);
});

test('paystack verification timeout stays pending and a later successful check completes payment', function () {
    $customer = User::factory()->customer()->create();
    $order = paystackTestOrder($customer);
    $transaction = PaymentTransaction::factory()->paystack()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'provider' => PaymentProvider::Paystack,
        'provider_reference' => 'FFPS'.$order->id.'RETRY001',
        'amount_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
    ]);

    $attempts = 0;
    Http::fake(function () use (&$attempts, $transaction) {
        $attempts++;

        if ($attempts <= 3) {
            throw new ConnectionException('Paystack verification timed out');
        }

        return Http::response(paystackVerifyResponse($transaction), 200);
    });

    app(VerifyPaystackPayment::class)->handle($transaction);
    expect($transaction->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and($attempts)->toBe(3);
    expect(PaymentTransactionAudit::query()
        ->where('payment_transaction_id', $transaction->id)
        ->where('event', 'gateway_checked')
        ->count())->toBe(1);

    app(VerifyPaystackPayment::class)->handle($transaction);
    expect($transaction->refresh()->status)->toBe(PaymentStatus::Success)
        ->and($attempts)->toBe(4);
});

test('paystack webhook requires valid signature and duplicate authenticated events are idempotent', function () {
    $customer = User::factory()->customer()->create();
    $order = paystackTestOrder($customer);
    $transaction = PaymentTransaction::factory()->paystack()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'provider' => PaymentProvider::Paystack,
        'provider_reference' => 'FFPS'.$order->id.'WEBHOOK1',
        'amount_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
    ]);

    Http::fake([
        'https://api.paystack.co/transaction/verify/*' => Http::response(
            paystackVerifyResponse($transaction),
            200,
        ),
    ]);

    $payload = json_encode([
        'event' => 'charge.success',
        'data' => [
            'id' => 445566,
            'status' => 'success',
            'reference' => $transaction->provider_reference,
            'amount' => 1450000,
            'currency' => 'NGN',
        ],
    ], JSON_THROW_ON_ERROR);

    $this->withHeaders(['X-Paystack-Signature' => 'invalid-signature'])
        ->postJson('/api/v1/payments/paystack/webhook', json_decode($payload, true, 512, JSON_THROW_ON_ERROR))
        ->assertUnauthorized();

    expect($transaction->refresh()->status)->toBe(PaymentStatus::Pending);
    Http::assertNothingSent();

    $this->withHeaders(paystackSignedWebhook($payload))
        ->postJson('/api/v1/payments/paystack/webhook', json_decode($payload, true, 512, JSON_THROW_ON_ERROR))
        ->assertOk()
        ->assertJsonPath('message', 'Webhook processed.');

    expect($transaction->refresh()->status)->toBe(PaymentStatus::Success);
    Http::assertSentCount(1);

    $this->withHeaders(paystackSignedWebhook($payload))
        ->postJson('/api/v1/payments/paystack/webhook', json_decode($payload, true, 512, JSON_THROW_ON_ERROR))
        ->assertOk();

    Http::assertSentCount(1);
    expect(PaymentTransactionAudit::query()
        ->where('payment_transaction_id', $transaction->id)
        ->where('event', 'gateway_verified')
        ->count())->toBe(1);
});

test('paystack webhook ignores unrelated events and unknown references', function () {
    Http::fake();

    $payload = json_encode([
        'event' => 'customer.identification.success',
        'data' => ['id' => 123, 'reference' => 'FFPS999UNKNOWN'],
    ], JSON_THROW_ON_ERROR);

    $this->withHeaders(paystackSignedWebhook($payload))
        ->postJson('/api/v1/payments/paystack/webhook', json_decode($payload, true, 512, JSON_THROW_ON_ERROR))
        ->assertOk()
        ->assertJsonPath('message', 'Ignored.');

    $payload = json_encode([
        'event' => 'charge.success',
        'data' => ['id' => 124, 'reference' => 'FFPS999UNKNOWN'],
    ], JSON_THROW_ON_ERROR);

    $this->withHeaders(paystackSignedWebhook($payload))
        ->postJson('/api/v1/payments/paystack/webhook', json_decode($payload, true, 512, JSON_THROW_ON_ERROR))
        ->assertOk()
        ->assertJsonPath('message', 'Ignored.');

    Http::assertNothingSent();
});

test('paystack provider identity is preserved when active gateway changes', function () {
    $customer = User::factory()->customer()->create();
    $order = paystackTestOrder($customer);
    $transaction = PaymentTransaction::factory()->paystack()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'provider' => PaymentProvider::Paystack,
        'provider_reference' => 'FFPS'.$order->id.'HISTORIC1',
        'amount_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
    ]);

    config()->set('payments.active_gateway', PaymentProvider::BankTransfer->value);

    Http::fake([
        'https://api.paystack.co/transaction/verify/*' => Http::response(
            paystackVerifyResponse($transaction),
            200,
        ),
    ]);

    app(VerifyPaystackPayment::class)->handle($transaction);

    expect($transaction->refresh()->provider)->toBe(PaymentProvider::Paystack)
        ->and($transaction->status)->toBe(PaymentStatus::Success);
});
