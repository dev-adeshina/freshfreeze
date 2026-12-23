
<?php

use App\Domains\Delivery\Actions\AssignRiderToOrder;
use App\Domains\Delivery\Actions\UpdateDeliveryProgress;
use App\Domains\Delivery\Enums\DeliveryStatus;
use App\Domains\Delivery\Models\Rider;
use App\Domains\Fulfillment\Models\FulfillmentItemRecord;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Domains\Order\Models\OrderStatusHistory;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

function orderManagementStaff(string $permission = 'orders.manage'): User
{
    $staff = User::factory()->staff()->create();
    $role = Role::query()->create(['name' => 'Orders '.uniqid(), 'slug' => 'orders-'.uniqid()]);
    $permissionRecord = Permission::query()->firstOrCreate(['slug' => $permission], ['name' => 'Manage orders']);
    $role->permissions()->sync([$permissionRecord->id]);
    $staff->roles()->sync([$role->id]);

    return $staff;
}

it('lists searchable orders and shows immutable purchase and payment details to staff', function (): void {
    $staff = orderManagementStaff();
    $customer = User::factory()->customer()->create(['name' => 'Amina Ogunleye']);
    $order = Order::factory()->for($customer, 'customer')->create([
        'order_number' => 'FF-ORDER-SEARCH',
        'customer_name' => 'Amina Ogunleye',
        'status' => OrderStatus::PendingPayment,
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_name' => 'Chicken breast snapshot',
        'variation_name' => 'Boneless',
        'requested_quantity' => '2.00',
        'unit_price_kobo' => 650000,
        'line_total_kobo' => 1300000,
    ]);
    PaymentTransaction::factory()->for($order)->create([
        'customer_id' => $customer->id,
        'status' => PaymentStatus::Success,
    ]);

    $this->actingAs($staff, 'staff')
        ->get('/admin/orders?q=FF-ORDER-SEARCH&status=pending_payment')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Orders')
            ->has('orders.data', 1)
            ->where('orders.data.0.order_number', 'FF-ORDER-SEARCH'));

    $this->actingAs($staff, 'staff')
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/OrderDetail')
            ->where('order.items.0.product_name', 'Chicken breast snapshot')
            ->where('order.customer.name', 'Amina Ogunleye')
            ->where('order.payments.0.status', 'success')
            ->has('order.status_history', 0));
});

it('requires a successful payment and permission before staff can advance an order', function (): void {
    $staff = orderManagementStaff();
    $order = Order::factory()->create(['status' => OrderStatus::PendingPayment]);

    $this->actingAs($staff, 'staff')
        ->post(route('admin.orders.status', $order), ['status' => OrderStatus::PaymentConfirmed->value])
        ->assertSessionHasErrors('status');
    expect($order->refresh()->status)->toBe(OrderStatus::PendingPayment);

    PaymentTransaction::factory()->for($order)->create([
        'customer_id' => $order->customer_id,
        'status' => PaymentStatus::Success,
    ]);

    $this->actingAs($staff, 'staff')
        ->post(route('admin.orders.status', $order), ['status' => OrderStatus::Delivered->value])
        ->assertSessionHasErrors('status');

    $this->actingAs($staff, 'staff')
        ->post(route('admin.orders.status', $order), ['status' => OrderStatus::PaymentConfirmed->value])
        ->assertRedirect(route('admin.orders.show', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::PaymentConfirmed)
        ->and(OrderStatusHistory::query()->where('order_id', $order->id)->latest('id')->value('to_status'))
        ->toBe(OrderStatus::PaymentConfirmed);

    $viewer = User::factory()->staff()->create();
    $this->actingAs($viewer, 'staff')
        ->post(route('admin.orders.status', $order), ['status' => OrderStatus::Accepted->value])
        ->assertForbidden();
});

it('rejects skipped lifecycle states and records authorized staff cancellation', function (): void {
    $staff = orderManagementStaff();
    $order = Order::factory()->create(['status' => OrderStatus::PendingPayment]);

    $this->actingAs($staff, 'staff')
        ->post(route('admin.orders.status', $order), ['status' => OrderStatus::Picking->value])
        ->assertSessionHasErrors('status');

    $this->actingAs($staff, 'staff')
        ->post(route('admin.orders.cancel', $order), ['reason' => 'Customer called support'])
        ->assertRedirect(route('admin.orders.show', $order));

    $history = $order->statusHistory()->latest('id')->firstOrFail();
    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($history->to_status)->toBe(OrderStatus::Cancelled)
        ->and($history->actor_id)->toBe($staff->id)
        ->and($history->reason)->toBe('Customer called support');
});

it('blocks staff cancellation of pre-orders until stock and payment handling is defined', function (): void {
    $staff = orderManagementStaff();
    $preOrder = Order::factory()->create([
        'status' => OrderStatus::PaymentConfirmed,
        'is_pre_order' => true,
    ]);

    $this->actingAs($staff, 'staff')
        ->post(route('admin.orders.cancel', $preOrder), ['reason' => 'No stock'])
        ->assertSessionHasErrors('order');

    $this->actingAs($staff, 'staff')
        ->post(route('admin.orders.status', $preOrder), ['status' => OrderStatus::Cancelled->value])
        ->assertSessionHasErrors('status');

    expect($preOrder->refresh()->status)->toBe(OrderStatus::PaymentConfirmed);
});

it('allows each consecutive lifecycle transition but never delivers an undispatched order', function (): void {
    $staff = orderManagementStaff();
    $deliveryPermission = Permission::query()->firstOrCreate(
        ['slug' => 'delivery.manage'],
        ['name' => 'Manage delivery'],
    );
    $staff->roles()->firstOrFail()->permissions()->attach($deliveryPermission);
    $order = Order::factory()->create(['status' => OrderStatus::PendingPayment]);
    PaymentTransaction::factory()->for($order)->create([
        'customer_id' => $order->customer_id,
        'status' => PaymentStatus::Success,
    ]);
    $item = OrderItem::factory()->for($order)->create();
    $fulfillmentRecord = FulfillmentItemRecord::query()->create([
        'order_item_id' => $item->id,
        'picked_by' => $staff->id,
        'picked_at' => now(),
        'packed_by' => $staff->id,
        'packed_at' => now(),
    ]);
    $fulfillmentRecord->measurements()->create([
        'measured_quantity' => $item->requested_quantity,
        'recorded_by' => $staff->id,
    ]);

    $this->actingAs($staff, 'staff')
        ->post(route('admin.orders.status', $order), ['status' => OrderStatus::PaymentConfirmed->value])
        ->assertRedirect();
    foreach ([
        OrderStatus::Accepted,
        OrderStatus::Picking,
        OrderStatus::Weighing,
        OrderStatus::Packing,
    ] as $status) {
        $this->actingAs($staff, 'staff')
            ->post(route('admin.orders.status', $order), ['status' => $status->value])
            ->assertRedirect();
    }
    $assignment = app(AssignRiderToOrder::class)->handle($order, Rider::factory()->create(), $staff);
    app(UpdateDeliveryProgress::class)->handle($assignment, DeliveryStatus::Dispatched, $staff);
    app(UpdateDeliveryProgress::class)->handle($assignment, DeliveryStatus::OnTheWay, $staff);
    app(UpdateDeliveryProgress::class)->handle($assignment, DeliveryStatus::Delivered, $staff);

    expect($order->refresh()->status)->toBe(OrderStatus::Delivered)
        ->and($order->statusHistory()->count())->toBe(8);
});

it('allows a customer to cancel only their own unpaid order before dispatch', function (): void {
    $customer = User::factory()->customer()->create();
    $otherCustomer = User::factory()->customer()->create();
    $ownOrder = Order::factory()->for($customer, 'customer')->create(['status' => OrderStatus::PendingPayment]);
    $otherOrder = Order::factory()->for($otherCustomer, 'customer')->create(['status' => OrderStatus::PendingPayment]);
    $dispatchedOrder = Order::factory()->for($customer, 'customer')->create(['status' => OrderStatus::Dispatched]);
    $paidOrder = Order::factory()->for($customer, 'customer')->create(['status' => OrderStatus::PendingPayment]);
    PaymentTransaction::factory()->for($paidOrder)->create([
        'customer_id' => $customer->id,
        'status' => PaymentStatus::Success,
    ]);
    $token = $customer->createToken('test', ['customer:access'])->plainTextToken;

    $this->withToken($token)
        ->postJson(route('api.v1.customer.orders.cancel', $ownOrder))
        ->assertOk()
        ->assertJsonPath('order.status', OrderStatus::Cancelled->value);

    $this->withToken($token)
        ->getJson(route('api.v1.customer.orders.show', $otherOrder))
        ->assertNotFound();

    $this->withToken($token)
        ->postJson(route('api.v1.customer.orders.cancel', $otherOrder))
        ->assertNotFound();
    $this->withToken($token)
        ->postJson(route('api.v1.customer.orders.cancel', $dispatchedOrder))
        ->assertUnprocessable();
    $this->withToken($token)
        ->postJson(route('api.v1.customer.orders.cancel', $paidOrder))
        ->assertUnprocessable();

    expect($ownOrder->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($otherOrder->refresh()->status)->toBe(OrderStatus::PendingPayment)
        ->and($dispatchedOrder->refresh()->status)->toBe(OrderStatus::Dispatched)
        ->and($paidOrder->refresh()->status)->toBe(OrderStatus::PendingPayment);
});
