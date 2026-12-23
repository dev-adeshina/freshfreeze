<?php

use App\Domains\Cart\Models\Cart;
use App\Domains\Catalog\Enums\ProductSaleUnit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Order\Actions\CreateOrderFromCart;
use App\Domains\Order\Enums\OrderChannel;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Payment\Enums\PaymentProvider;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentGatewaySetting;
use App\Domains\Payment\Models\PaymentGatewaySettingAudit;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Domains\Payment\Models\PaymentTransactionAudit;
use App\Domains\Pricing\Models\ProductPrice;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

function paymentOrder(User $customer): Order
{
    $category = ProductCategory::factory()->create(['is_active' => true]);
    $product = Product::factory()->published()->create([
        'category_id' => $category->id,
        'is_published' => true,
        'is_pre_order_eligible' => false,
    ]);
    $variation = ProductVariation::factory()->create([
        'product_id' => $product->id,
        'sale_unit' => ProductSaleUnit::Kilogram,
        'min_quantity' => '0.50',
        'max_quantity' => '20.00',
        'step_quantity' => '0.50',
        'is_active' => true,
    ]);
    ProductPrice::query()->create([
        'product_variation_id' => $variation->id,
        'price_kobo' => 650000,
        'effective_at' => now(),
    ]);
    $location = InventoryLocation::firstOrCreate(
        ['code' => 'IBADAN-MAIN'],
        ['name' => 'Ibadan Main Warehouse', 'city' => 'Ibadan', 'is_active' => true, 'is_default' => true],
    );
    InventoryBatch::factory()->create([
        'inventory_location_id' => $location->id,
        'product_variation_id' => $variation->id,
        'quantity_received' => '10.00',
        'on_hand_quantity' => '10.00',
        'status' => InventoryBatchStatus::Active,
        'expires_at' => null,
    ]);

    $address = $customer->addresses()->create([
        'label' => 'Home',
        'street' => '12 Awolowo Avenue',
        'city' => 'Ibadan',
        'state' => 'Oyo',
        'delivery_zone' => 'Bodija',
        'is_default' => true,
    ]);

    $cart = Cart::query()->firstOrCreate(['user_id' => $customer->id]);
    $cart->items()->create([
        'product_variation_id' => $variation->id,
        'quantity' => '2.00',
    ]);

    $result = app(CreateOrderFromCart::class)->handle($customer, [
        'delivery_address_id' => $address->id,
        'delivery_zone' => 'Bodija',
        'delivery_window' => 'ASAP',
        'idempotency_key' => 'order-key-1',
        'expected_totals_kobo' => [
            'subtotal_kobo' => 1300000,
            'delivery_fee_kobo' => 150000,
            'total_kobo' => 1450000,
        ],
    ], OrderChannel::Web);

    return Order::query()->findOrFail($result['order']['id']);
}

function paymentVerifier(): User
{
    $user = User::factory()->staff()->create();
    $role = Role::query()->create(['name' => 'Finance '.uniqid(), 'slug' => 'finance-'.uniqid()]);
    $permission = Permission::query()->firstOrCreate(['slug' => 'payments.verify'], ['name' => 'Verify payments']);
    $role->permissions()->syncWithoutDetaching([$permission->id]);
    $user->roles()->syncWithoutDetaching([$role->id]);

    return $user;
}

function paymentGatewayManager(): User
{
    $user = User::factory()->staff()->create();
    $role = Role::query()->create(['name' => 'Gateway Manager '.uniqid(), 'slug' => 'gateway-manager-'.uniqid()]);
    $permission = Permission::query()->firstOrCreate(
        ['slug' => 'payments.manage-gateways'],
        ['name' => 'Manage payment gateways'],
    );
    $role->permissions()->attach($permission);
    $user->roles()->attach($role);

    return $user->refresh();
}

test('customer can initiate bank transfer and capture reference for owned order', function () {
    $customer = User::factory()->customer()->create();
    $order = paymentOrder($customer);

    $this->actingAs($customer, 'web')
        ->post(route('orders.payments.bank-transfer.store', $order), ['idempotency_key' => 'pay-1'])
        ->assertRedirect(route('confirmation', ['order' => $order->order_number]));

    $transaction = PaymentTransaction::query()->firstOrFail();
    expect($transaction->order_id)->toBe($order->id)
        ->and($transaction->customer_id)->toBe($customer->id)
        ->and($transaction->provider)->toBe(PaymentProvider::BankTransfer)
        ->and($transaction->status)->toBe(PaymentStatus::Pending)
        ->and($transaction->amount_kobo)->toBe(1450000)
        ->and($transaction->currency)->toBe('NGN')
        ->and($transaction->provider_reference)->toStartWith('FF-BT-')
        ->and($transaction->idempotency_key)->toBe('pay-1')
        ->and($transaction->instructions)->toBeArray()
        ->and($transaction->instructions['bank_name'])->not->toBe('');

    $this->actingAs($customer, 'web')
        ->post(route('payments.reference.store', $transaction), ['customer_reference' => 'BANK-REF-123'])
        ->assertRedirect(route('confirmation', ['order' => $order->order_number]));

    expect($transaction->refresh()->customer_reference)->toBe('BANK-REF-123');
    $this->assertDatabaseHas('payment_transaction_audits', [
        'payment_transaction_id' => $transaction->id,
        'event' => 'reference_captured',
    ]);
});

test('authorized gateway selection controls new payments without rewriting historical payments', function () {
    config([
        'payments.paystack.secret_key' => 'test-paystack-secret',
        'payments.paystack.webhook_secret' => 'test-paystack-webhook',
        'payments.bank_transfer.account_name' => 'Fresh Freeze',
        'payments.bank_transfer.account_number' => '1234567890',
        'payments.bank_transfer.bank_name' => 'Access Bank',
    ]);
    Http::fake([
        'api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => ['authorization_url' => 'https://checkout.paystack.com/test'],
        ]),
    ]);

    $customer = User::factory()->customer()->create();
    $firstOrder = paymentOrder($customer);
    $admin = paymentGatewayManager();

    $this->actingAs($admin, 'staff')
        ->put(route('admin.payments.gateway.update'), ['active_gateway' => PaymentProvider::Paystack->value])
        ->assertRedirect(route('admin.payments'));

    $this->actingAs($customer, 'web')
        ->post(route('orders.payments.flutterwave.store', $firstOrder), ['idempotency_key' => 'gateway-first'])
        ->assertRedirect();

    $historical = PaymentTransaction::query()->where('order_id', $firstOrder->id)->firstOrFail();
    expect($historical->provider)->toBe(PaymentProvider::Paystack);

    $this->actingAs($admin, 'staff')
        ->put(route('admin.payments.gateway.update'), ['active_gateway' => PaymentProvider::BankTransfer->value])
        ->assertRedirect(route('admin.payments'));
    expect(PaymentGatewaySetting::query()->value('active_gateway'))->toBe(PaymentProvider::BankTransfer->value);

    $secondCustomer = User::factory()->customer()->create();
    $secondOrder = paymentOrder($secondCustomer);
    $this->actingAs($secondCustomer, 'web')
        ->post(route('orders.payments.paystack.store', $secondOrder), ['idempotency_key' => 'gateway-second'])
        ->assertRedirect(route('confirmation', ['order' => $secondOrder->order_number]));

    expect($historical->refresh()->provider)->toBe(PaymentProvider::Paystack)
        ->and($historical->provider_reference)->toStartWith('FFPS')
        ->and(PaymentTransaction::query()->where('order_id', $secondOrder->id)->firstOrFail()->provider)
        ->toBe(PaymentProvider::BankTransfer)
        ->and(PaymentGatewaySetting::query()->value('updated_by'))->toBe($admin->id);

    expect(PaymentGatewaySettingAudit::query()->count())->toBe(2)
        ->and(PaymentGatewaySettingAudit::query()->latest('id')->value('from_gateway'))->toBe(PaymentProvider::Paystack->value)
        ->and(PaymentGatewaySettingAudit::query()->latest('id')->value('to_gateway'))->toBe(PaymentProvider::BankTransfer->value);
});

test('gateway changes require dedicated permission and reject incomplete provider configuration', function () {
    config([
        'payments.flutterwave.secret_key' => null,
        'payments.flutterwave.webhook_secret' => null,
    ]);
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff, 'staff')
        ->put(route('admin.payments.gateway.update'), ['active_gateway' => PaymentProvider::Paystack->value])
        ->assertForbidden();

    $admin = paymentGatewayManager();

    $this->actingAs($admin, 'staff')
        ->put(route('admin.payments.gateway.update'), ['active_gateway' => PaymentProvider::Flutterwave->value])
        ->assertSessionHasErrors('active_gateway');

    expect(PaymentGatewaySetting::query()->exists())->toBeFalse();

    config([
        'payments.paystack.secret_key' => 'gateway-test-secret-value',
        'payments.paystack.webhook_secret' => 'gateway-test-webhook-value',
    ]);

    $this->actingAs($admin, 'staff')
        ->get(route('admin.payments'))
        ->assertOk()
        ->assertDontSee('gateway-test-secret-value')
        ->assertDontSee('gateway-test-webhook-value')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Payments')
            ->where('gateways.1.configured', true));
});

test('bank transfer initiation is idempotent and does not duplicate payment effects', function () {
    $customer = User::factory()->customer()->create();
    $order = paymentOrder($customer);

    $this->actingAs($customer, 'web')
        ->post(route('orders.payments.bank-transfer.store', $order), ['idempotency_key' => 'same-key'])
        ->assertRedirect();
    $this->actingAs($customer, 'web')
        ->post(route('orders.payments.bank-transfer.store', $order), ['idempotency_key' => 'same-key'])
        ->assertRedirect();

    expect(PaymentTransaction::query()->count())->toBe(1);
    $transaction = PaymentTransaction::query()->firstOrFail();
    expect($transaction->provider_reference)->toStartWith('FF-BT-');
});

test('authorized staff can manually verify pending bank transfer and duplicate verification is safe', function () {
    $customer = User::factory()->customer()->create();
    $order = paymentOrder($customer);
    $transaction = PaymentTransaction::query()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'provider' => PaymentProvider::BankTransfer,
        'provider_reference' => 'FF-BT-TESTREF1',
        'idempotency_key' => 'manual-1',
        'amount_kobo' => $order->total_kobo,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
        'instructions' => ['bank_name' => 'Test Bank'],
    ]);
    $verifier = paymentVerifier();

    $this->actingAs($verifier, 'staff')
        ->post(route('admin.payments.verify', $transaction), ['note' => 'Matched transfer'])
        ->assertRedirect(route('admin.payments'));

    $transaction->refresh();
    expect($transaction->status)->toBe(PaymentStatus::Success)
        ->and($transaction->verified_by)->toBe($verifier->id)
        ->and($transaction->verified_at)->not->toBeNull();

    $this->actingAs($verifier, 'staff')
        ->post(route('admin.payments.verify', $transaction), ['note' => 'Duplicate click'])
        ->assertRedirect(route('admin.payments'));

    expect($transaction->refresh()->status)->toBe(PaymentStatus::Success);
    expect(PaymentTransactionAudit::query()->where('payment_transaction_id', $transaction->id)->where('event', 'manual_verified')->count())->toBe(1);
    expect($order->refresh()->status)->toBe(OrderStatus::PendingPayment);
});

test('unauthorized staff cannot verify payments', function () {
    $customer = User::factory()->customer()->create();
    $order = paymentOrder($customer);
    $transaction = PaymentTransaction::query()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'provider' => PaymentProvider::BankTransfer,
        'provider_reference' => 'FF-BT-TESTREF2',
        'idempotency_key' => 'manual-2',
        'amount_kobo' => $order->total_kobo,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
        'instructions' => ['bank_name' => 'Test Bank'],
    ]);

    $staff = User::factory()->staff()->create();

    $this->actingAs($staff, 'staff')
        ->post(route('admin.payments.verify', $transaction))
        ->assertForbidden();

    expect($transaction->refresh()->status)->toBe(PaymentStatus::Pending)
        ->and($transaction->verified_by)->toBeNull();
});

test('authorized staff can mark a pending bank transfer as failed and duplicate failure is safe', function () {
    $customer = User::factory()->customer()->create();
    $order = paymentOrder($customer);
    $transaction = PaymentTransaction::query()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
        'provider' => PaymentProvider::BankTransfer,
        'provider_reference' => 'FF-BT-TESTREF3',
        'idempotency_key' => 'manual-fail-1',
        'amount_kobo' => $order->total_kobo,
        'currency' => 'NGN',
        'status' => PaymentStatus::Pending,
        'instructions' => ['bank_name' => 'Test Bank'],
    ]);
    $verifier = paymentVerifier();

    $this->actingAs($verifier, 'staff')
        ->post(route('admin.payments.fail', $transaction), ['reason' => 'Transfer not received'])
        ->assertRedirect(route('admin.payments'));

    $transaction->refresh();
    expect($transaction->status)->toBe(PaymentStatus::Failed)
        ->and($transaction->failure_reason)->toBe('Transfer not received');

    $this->actingAs($verifier, 'staff')
        ->post(route('admin.payments.fail', $transaction), ['reason' => 'Duplicate click'])
        ->assertRedirect(route('admin.payments'));

    expect(PaymentTransactionAudit::query()->where('payment_transaction_id', $transaction->id)->where('event', 'manual_failed')->count())->toBe(1);
    expect($order->refresh()->status)->toBe(OrderStatus::PendingPayment);
});

test('existing transaction provider identity cannot change when active gateway changes', function () {
    config()->set('payments.active_gateway', PaymentProvider::BankTransfer->value);

    $customer = User::factory()->customer()->create();
    $order = paymentOrder($customer);

    $this->actingAs($customer, 'web')
        ->post(route('orders.payments.bank-transfer.store', $order), ['idempotency_key' => 'provider-lock'])
        ->assertRedirect();

    $transaction = PaymentTransaction::query()->firstOrFail();
    $originalReference = $transaction->provider_reference;

    config()->set('payments.active_gateway', PaymentProvider::Paystack->value);

    $this->actingAs($customer, 'web')
        ->post(route('orders.payments.bank-transfer.store', $order), ['idempotency_key' => 'provider-lock'])
        ->assertRedirect();

    $transaction->refresh();
    expect($transaction->provider)->toBe(PaymentProvider::BankTransfer)
        ->and($transaction->provider_reference)->toBe($originalReference)
        ->and(PaymentTransaction::query()->count())->toBe(1);

    config()->set('payments.active_gateway', PaymentProvider::BankTransfer->value);
});

test('api payment initiation and duplicate verification attempts do not duplicate effects', function () {
    $customer = User::factory()->customer()->create();
    $order = paymentOrder($customer);
    $token = $customer->createToken('test-device', ['customer:access'])->plainTextToken;

    $first = $this->withToken($token)->postJson("/api/v1/customer/orders/{$order->id}/payments/bank-transfer", [
        'idempotency_key' => 'api-pay-1',
    ])->assertCreated();
    $second = $this->withToken($token)->postJson("/api/v1/customer/orders/{$order->id}/payments/bank-transfer", [
        'idempotency_key' => 'api-pay-1',
    ])->assertOk();

    expect($first->json('payment.provider_reference'))->toBe($second->json('payment.provider_reference'));
    expect(PaymentTransaction::query()->count())->toBe(1);

    $transaction = PaymentTransaction::query()->firstOrFail();
    $verifier = paymentVerifier();

    $this->actingAs($verifier, 'staff')->post(route('admin.payments.verify', $transaction))->assertRedirect();
    $this->actingAs($verifier, 'staff')->post(route('admin.payments.verify', $transaction))->assertRedirect();

    expect(PaymentTransactionAudit::query()->where('payment_transaction_id', $transaction->id)->where('event', 'manual_verified')->count())->toBe(1);
    expect($transaction->refresh()->status)->toBe(PaymentStatus::Success);
});
