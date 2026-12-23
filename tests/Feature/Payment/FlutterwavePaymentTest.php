<?php

use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Payment\Actions\VerifyFlutterwavePayment;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Models\PaymentTransactionAudit;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config()->set('payments.active_gateway', PaymentProvider::BankTransfer->value);
    config()->set('payments.flutterwave.secret_key', 'FLWSECK_TEST_UNIT_KEY');
    config()->set('payments.flutterwave.public_key', 'FLWPUBK_TEST_UNIT_KEY');
    config()->set('payments.flutterwave.webhook_secret', 'flutterwave-unit-webhook-secret');
    config()->set('payments.flutterwave.base_url', 'https://api.flutterwave.test/v3');
    config()->set('payments.flutterwave.callback_url', 'https://freshfreeze.test/payments/flutterwave/callback');
    config()->set('payments.flutterwave.fallback_email', 'payments@freshfreeze.test');
});

function flutterwaveTestOrder(User $customer): Order
{
    return Order::factory()->create([
        'customer_id' => $customer->id,
        'total_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => OrderStatus::PendingPayment,
    ]);
}

function flutterwaveVerifyResponse(PaymentTransaction $transaction, string $status = 'successful', array $overrides = []): array
{
    return array_merge([
        'status' => 'success',
        'message' => 'Transaction fetched successfully',
        'data' => [
            'id' => 445566,
            'tx_ref' => $transaction->provider_reference,
            'flw_ref' => 'FLW-MOCK-REFERENCE',
            'amount' => '14500.00',
            'currency' => 'NGN',
            'status' => $status,
            'gateway_response' => $status === 'successful' ? 'Successful' : 'Payment declined',
            'created_at' => '2026-12-23T12:00:00.000Z',
        ],
    ], $overrides);
}

test('web flutterwave initiation uses server amount and reference and replays the same authorization url', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.flutterwave.test/v3/payments' => Http::response([
            'status' => 'success',
            'data' => ['link' => 'https://checkout.flutterwave.com/test-auth-url'],
        ]),
    ]);

    $customer = User::factory()->customer()->create();
    $order = flutterwaveTestOrder($customer);

    $this->actingAs($customer, 'web')
        ->withHeader('X-Inertia', 'true')
        ->post(route('orders.payments.flutterwave.store', $order), [
            'idempotency_key' => 'flw-init-1',
            'amount' => 1,
            'reference' => 'client-reference',
        ])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'https://checkout.flutterwave.com/test-auth-url');

    $transaction = PaymentTransaction::query()->firstOrFail();

    Http::assertSent(function ($request) use ($order, $transaction): bool {
        $body = $request->data();

        return $request->url() === 'https://api.flutterwave.test/v3/payments'
            && $request->hasHeader('Authorization', 'Bearer FLWSECK_TEST_UNIT_KEY')
            && $body['amount'] === '14500.00'
            && $body['currency'] === 'NGN'
            && str_starts_with($body['tx_ref'], 'FFFW'.$order->id)
            && $body['tx_ref'] === $transaction->provider_reference
            && $body['tx_ref'] !== 'client-reference'
            && $body['redirect_url'] === config('payments.flutterwave.callback_url')
            && $body['meta']['order_id'] === $order->id
            && $body['meta']['payment_transaction_id'] === $transaction->id;
    });

    expect($transaction->provider)->toBe(PaymentProvider::Flutterwave)
        ->and($transaction->status)->toBe(PaymentStatus::Pending)
        ->and($transaction->amount_kobo)->toBe(1450000)
        ->and($transaction->instructions['authorization_url'])->toBe('https://checkout.flutterwave.com/test-auth-url');

    $this->actingAs($customer, 'web')
        ->withHeader('X-Inertia', 'true')
        ->post(route('orders.payments.flutterwave.store', $order), ['idempotency_key' => 'flw-init-1'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'https://checkout.flutterwave.com/test-auth-url');

    expect(PaymentTransaction::query()->count())->toBe(1);
    Http::assertSentCount(1);
});

test('api flutterwave initiation returns the authorization url and safe payment summary', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.flutterwave.test/v3/payments' => Http::response([
            'status' => 'success',
            'data' => ['link' => 'https://checkout.flutterwave.com/api-auth-url'],
        ]),
    ]);

    $customer = User::factory()->customer()->create();
    $order = flutterwaveTestOrder($customer);
    $token = $customer->createToken('flutterwave-device', ['customer:access'])->plainTextToken;

    $response = $this->withToken($token)
        ->postJson("/api/v1/customer/orders/{$order->id}/payments/flutterwave", ['idempotency_key' => 'flw-api-1'])
        ->assertCreated()
        ->assertJsonPath('authorization_url', 'https://checkout.flutterwave.com/api-auth-url')
        ->assertJsonPath('payment.provider', 'flutterwave')
        ->assertJsonPath('payment.status', 'pending')
        ->assertJsonPath('payment.amount_kobo', 1450000);

    $transaction = PaymentTransaction::query()->findOrFail($response->json('payment.id'));
    expect($transaction->customer_id)->toBe($customer->id);
});

test('flutterwave callback requires matching server-verified payment evidence and leaves order state unchanged', function () {
    Http::preventStrayRequests();
    $customer = User::factory()->customer()->create();
    $order = flutterwaveTestOrder($customer);
    $transaction = PaymentTransaction::factory()->flutterwave()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'amount_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
    ]);

    Http::fake([
        'https://api.flutterwave.test/v3/transactions/verify_by_reference*' => Http::response(
            flutterwaveVerifyResponse($transaction),
        ),
    ]);

    $this->get(route('payments.flutterwave.callback', ['tx_ref' => $transaction->provider_reference]))
        ->assertRedirect(route('confirmation', ['order' => $order->order_number]));

    Http::assertSent(fn ($request): bool => str_contains($request->url(), '/transactions/verify_by_reference')
        && $request->hasHeader('Authorization', 'Bearer FLWSECK_TEST_UNIT_KEY'));

    expect($transaction->refresh()->status)->toBe(PaymentStatus::Success)
        ->and($transaction->verified_at)->not->toBeNull()
        ->and($order->refresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and(PaymentTransactionAudit::query()
            ->where('payment_transaction_id', $transaction->id)
            ->where('event', 'gateway_verified')
            ->count())->toBe(1);

    $this->get(route('payments.flutterwave.callback', ['tx_ref' => $transaction->provider_reference]))
        ->assertRedirect(route('confirmation', ['order' => $order->order_number]));

    expect(PaymentTransactionAudit::query()
        ->where('payment_transaction_id', $transaction->id)
        ->where('event', 'gateway_verified')
        ->count())->toBe(1);
    Http::assertSentCount(1);
});

test('flutterwave failed state is recorded but mismatched success evidence stays pending', function () {
    Http::preventStrayRequests();
    $customer = User::factory()->customer()->create();
    $order = flutterwaveTestOrder($customer);
    $failed = PaymentTransaction::factory()->flutterwave()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'amount_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
    ]);
    $mismatched = PaymentTransaction::factory()->flutterwave()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'amount_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
    ]);

    Http::fake([
        'https://api.flutterwave.test/v3/transactions/verify_by_reference*' => fn ($request) => Http::response(
            str_contains($request->url(), $failed->provider_reference)
                ? flutterwaveVerifyResponse($failed, 'failed')
                : flutterwaveVerifyResponse($mismatched, 'successful', ['data' => array_merge(
                    flutterwaveVerifyResponse($mismatched)['data'],
                    ['amount' => '1.00'],
                )]),
        ),
    ]);

    app(VerifyFlutterwavePayment::class)->handle($failed);
    app(VerifyFlutterwavePayment::class)->handle($mismatched);

    expect($failed->refresh()->status)->toBe(PaymentStatus::Failed)
        ->and($failed->failure_reason)->toBe('Payment declined')
        ->and($mismatched->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and($order->refresh()->status)->toBe(OrderStatus::PendingPayment);
});

test('flutterwave verification timeout stays pending and a later check can succeed', function () {
    Http::preventStrayRequests();
    $customer = User::factory()->customer()->create();
    $order = flutterwaveTestOrder($customer);
    $transaction = PaymentTransaction::factory()->flutterwave()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'amount_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
    ]);

    $attempts = 0;
    Http::fake(function () use (&$attempts, $transaction) {
        $attempts++;

        if ($attempts <= 3) {
            throw new ConnectionException('Flutterwave verification timed out');
        }

        return Http::response(flutterwaveVerifyResponse($transaction));
    });

    app(VerifyFlutterwavePayment::class)->handle($transaction);

    expect($transaction->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and($attempts)->toBe(3)
        ->and(PaymentTransactionAudit::query()
            ->where('payment_transaction_id', $transaction->id)
            ->where('event', 'gateway_checked')
            ->count())->toBe(1);

    app(VerifyFlutterwavePayment::class)->handle($transaction);

    expect($transaction->refresh()->status)->toBe(PaymentStatus::Success)
        ->and($attempts)->toBe(4);
});

test('flutterwave webhook rejects invalid signatures and processes a repeated authenticated event once', function () {
    Http::preventStrayRequests();
    $customer = User::factory()->customer()->create();
    $order = flutterwaveTestOrder($customer);
    $transaction = PaymentTransaction::factory()->flutterwave()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'amount_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
    ]);

    Http::fake([
        'https://api.flutterwave.test/v3/transactions/verify_by_reference*' => Http::response(
            flutterwaveVerifyResponse($transaction),
        ),
    ]);

    $payload = [
        'event' => 'charge.completed',
        'data' => [
            'id' => 778899,
            'status' => 'successful',
            'tx_ref' => $transaction->provider_reference,
        ],
    ];

    $this->withHeader('verif-hash', 'invalid')
        ->postJson('/api/v1/payments/flutterwave/webhook', $payload)
        ->assertUnauthorized();

    expect($transaction->refresh()->status)->toBe(PaymentStatus::Pending);
    Http::assertNothingSent();

    $headers = ['verif-hash' => config('payments.flutterwave.webhook_secret')];
    $this->withHeaders($headers)
        ->postJson('/api/v1/payments/flutterwave/webhook', $payload)
        ->assertOk()
        ->assertJsonPath('message', 'Webhook processed.');

    $this->withHeaders($headers)
        ->postJson('/api/v1/payments/flutterwave/webhook', $payload)
        ->assertOk();

    expect($transaction->refresh()->status)->toBe(PaymentStatus::Success)
        ->and(PaymentTransactionAudit::query()
            ->where('payment_transaction_id', $transaction->id)
            ->where('event', 'gateway_verified')
            ->count())->toBe(1);
    Http::assertSentCount(1);
});

test('flutterwave webhook ignores unrelated events and unknown references', function () {
    Http::preventStrayRequests();
    Http::fake(['https://api.flutterwave.test/*' => Http::response()]);

    $headers = ['verif-hash' => config('payments.flutterwave.webhook_secret')];

    $this->withHeaders($headers)
        ->postJson('/api/v1/payments/flutterwave/webhook', [
            'event' => 'customer.created',
            'data' => ['tx_ref' => 'FFFW-UNKNOWN'],
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Ignored.');

    $this->withHeaders($headers)
        ->postJson('/api/v1/payments/flutterwave/webhook', [
            'event' => 'charge.completed',
            'data' => ['tx_ref' => 'FFFW-UNKNOWN'],
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Ignored.');

    Http::assertNothingSent();
});

test('flutterwave verification preserves historical provider identity when another gateway is active', function () {
    Http::preventStrayRequests();
    $customer = User::factory()->customer()->create();
    $order = flutterwaveTestOrder($customer);
    $transaction = PaymentTransaction::factory()->flutterwave()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'amount_kobo' => 1450000,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
    ]);

    Http::fake([
        'https://api.flutterwave.test/v3/transactions/verify_by_reference*' => Http::response(
            flutterwaveVerifyResponse($transaction),
        ),
    ]);

    app(VerifyFlutterwavePayment::class)->handle($transaction);

    expect($transaction->refresh()->provider)->toBe(PaymentProvider::Flutterwave)
        ->and($transaction->status)->toBe(PaymentStatus::Success);
});
