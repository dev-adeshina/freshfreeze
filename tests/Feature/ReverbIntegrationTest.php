<?php

use App\Domains\Communication\Notifications\CustomerBusinessNotification;
use App\Domains\Delivery\Events\RiderAssigned;
use App\Domains\Delivery\Models\DeliveryAssignment;
use App\Domains\Order\Actions\TransitionOrderStatus;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Realtime\Events\OrderRealtimeUpdated;
use App\Domains\Realtime\Events\StaffNotificationRealtimeUpdated;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;

function broadcastAuthResponse(?User $actor, string $guard, string $channel): TestResponse
{
    $test = test();

    if ($actor !== null) {
        $test->actingAs($actor, $guard);
    }

    return $test->post('/broadcasting/auth', [
        'channel_name' => $channel,
        'socket_id' => '12345.67890',
    ]);
}

function staffWithPermission(string $permission): User
{
    $staff = User::factory()->staff()->create();
    $role = Role::query()->create([
        'name' => 'Operations '.$staff->id,
        'slug' => 'operations-'.$staff->id,
    ]);
    $role->permissions()->attach(Permission::query()->create([
        'name' => $permission,
        'slug' => $permission,
    ]));
    $staff->roles()->attach($role);

    return $staff->refresh();
}

beforeEach(function (): void {
    config(['broadcasting.default' => 'reverb']);
    Broadcast::forgetDrivers();
    require base_path('routes/channels.php');
});

it('authorizes private customer order channels only for the owning active customer', function (): void {
    $customer = User::factory()->customer()->create();
    $otherCustomer = User::factory()->customer()->create();
    $inactiveCustomer = User::factory()->customer()->inactive()->create();
    $staff = User::factory()->staff()->create();

    $own = broadcastAuthResponse($customer, 'web', 'private-customers.'.$customer->id.'.orders');
    $own->assertOk()->assertJsonStructure(['auth']);

    broadcastAuthResponse($customer, 'web', 'private-customers.'.$otherCustomer->id.'.orders')
        ->assertForbidden();
    broadcastAuthResponse($customer, 'web', 'private-staff.operations')
        ->assertForbidden();
    broadcastAuthResponse($customer, 'web', 'private-staff.'.$staff->id.'.notifications')
        ->assertForbidden();
    broadcastAuthResponse($inactiveCustomer, 'web', 'private-customers.'.$inactiveCustomer->id.'.orders')
        ->assertForbidden();
    broadcastAuthResponse($staff, 'staff', 'private-customers.'.$customer->id.'.orders')
        ->assertForbidden();
    broadcastAuthResponse(null, 'web', 'private-customers.'.$customer->id.'.orders')
        ->assertForbidden();
});

it('authorizes private staff channels only for active staff and their own notifications', function (): void {
    $staff = User::factory()->staff()->create();
    $otherStaff = User::factory()->staff()->create();
    $inactiveStaff = User::factory()->staff()->inactive()->create();
    $customer = User::factory()->customer()->create();

    broadcastAuthResponse($staff, 'staff', 'private-staff.operations')
        ->assertOk()->assertJsonStructure(['auth']);
    broadcastAuthResponse($staff, 'staff', 'private-staff.'.$staff->id.'.notifications')
        ->assertOk()->assertJsonStructure(['auth']);

    broadcastAuthResponse($staff, 'staff', 'private-staff.'.$otherStaff->id.'.notifications')
        ->assertForbidden();
    broadcastAuthResponse($inactiveStaff, 'staff', 'private-staff.operations')
        ->assertForbidden();
    broadcastAuthResponse($customer, 'web', 'private-staff.operations')
        ->assertForbidden();
    broadcastAuthResponse(null, 'staff', 'private-staff.operations')
        ->assertForbidden();
});

it('broadcasts minimal safe payloads on private channels', function (): void {
    $customer = User::factory()->customer()->create(['email' => 'private@example.test']);
    $order = Order::factory()->for($customer, 'customer')->create([
        'total_kobo' => 800000,
        'customer_phone' => '+2348012345678',
        'customer_email' => 'private@example.test',
    ]);

    $orderEvent = new OrderRealtimeUpdated($order->id);

    expect(array_map(fn ($channel) => $channel->name, $orderEvent->broadcastOn()))
        ->toBe(['private-staff.operations', 'private-customers.'.$customer->id.'.orders']);
    expect($orderEvent->broadcastAs())->toBe('order.updated');
    expect($orderEvent->broadcastWith())->toBe(['order_id' => $order->id]);
    expect($orderEvent->afterCommit)->toBeTrue();

    $staffEvent = new StaffNotificationRealtimeUpdated(42);

    expect(array_map(fn ($channel) => $channel->name, $staffEvent->broadcastOn()))
        ->toBe(['private-staff.42.notifications']);
    expect($staffEvent->broadcastAs())->toBe('notification.updated');
    expect($staffEvent->broadcastWith())->toBe(['staff_user_id' => 42]);
    expect($staffEvent->afterCommit)->toBeTrue();

    $serialized = json_encode([
        ...$orderEvent->broadcastWith(),
        ...$staffEvent->broadcastWith(),
    ]);

    expect($serialized)->not->toContain('private@example.test')
        ->not->toContain('+2348012345678')
        ->not->toContain('800000')
        ->not->toContain('secret')
        ->not->toContain('reference');
});

it('dispatches realtime updates after committed order status changes and rider assignments', function (): void {
    Event::fake([OrderRealtimeUpdated::class, StaffNotificationRealtimeUpdated::class]);

    $staff = staffWithPermission('orders.manage');
    $customer = User::factory()->customer()->create();
    $order = Order::factory()->for($customer, 'customer')->create(['status' => OrderStatus::PaymentConfirmed]);

    app(TransitionOrderStatus::class)->handle($order, OrderStatus::Accepted, $staff);

    expect($order->refresh()->status)->toBe(OrderStatus::Accepted);
    Event::assertDispatched(OrderRealtimeUpdated::class, fn (OrderRealtimeUpdated $event): bool => $event->orderId === $order->id);

    $assignment = DeliveryAssignment::factory()->create(['order_id' => $order->id]);
    RiderAssigned::dispatch($assignment->id);

    Event::assertDispatchedTimes(OrderRealtimeUpdated::class, 2);
    Event::assertDispatched(OrderRealtimeUpdated::class, fn (OrderRealtimeUpdated $event): bool => $event->orderId === $order->id);
});

it('dispatches staff notification realtime updates only for database notifications to active staff', function (): void {
    Event::fake([StaffNotificationRealtimeUpdated::class]);

    $staff = User::factory()->staff()->create();
    $otherStaff = User::factory()->staff()->inactive()->create();
    $customer = User::factory()->customer()->create();
    $notification = new CustomerBusinessNotification([
        'type' => 'order_status',
        'title' => 'Order update',
        'message' => 'Your order status changed.',
    ]);

    event(new NotificationSent($staff, $notification, 'database'));
    event(new NotificationSent($customer, $notification, 'database'));
    event(new NotificationSent($staff, $notification, 'mail'));
    event(new NotificationSent($otherStaff, $notification, 'database'));

    Event::assertDispatchedTimes(StaffNotificationRealtimeUpdated::class, 1);
    Event::assertDispatched(
        StaffNotificationRealtimeUpdated::class,
        fn (StaffNotificationRealtimeUpdated $event): bool => $event->staffUserId === $staff->id,
    );
});

it('keeps persisted order state intact when Reverb broadcast fails', function (): void {
    Broadcast::shouldReceive('connection')->andThrow(new RuntimeException('Reverb unavailable.'));
    Log::spy();

    $staff = staffWithPermission('orders.manage');
    $customer = User::factory()->customer()->create();
    $order = Order::factory()->for($customer, 'customer')->create(['status' => OrderStatus::PaymentConfirmed]);

    app(TransitionOrderStatus::class)->handle($order, OrderStatus::Accepted, $staff);

    expect($order->refresh()->status)->toBe(OrderStatus::Accepted);
    expect($order->statusHistory()->where('to_status', OrderStatus::Accepted->value)->exists())->toBeTrue();
    Log::shouldHaveReceived('warning')->once()->with('Realtime broadcast dispatch failed.', Mockery::type('array'));
});

it('refetches authoritative state via partial reloads after an invalidation', function (): void {
    $staff = staffWithPermission('orders.manage');
    $customer = User::factory()->customer()->create();
    $order = Order::factory()->for($customer, 'customer')->create(['status' => OrderStatus::PaymentConfirmed]);

    $this->actingAs($customer)
        ->get('/track-order?order='.$order->id)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('customer/TrackOrder')
            ->where('tracking.status', OrderStatus::PaymentConfirmed->value)
            ->reload(
                fn ($reloaded) => $reloaded->where('tracking.status', OrderStatus::PaymentConfirmed->value),
                only: 'tracking,orders',
            ));

    app(TransitionOrderStatus::class)->handle($order, OrderStatus::Accepted, $staff);

    $this->actingAs($customer)
        ->get('/track-order?order='.$order->id)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('customer/TrackOrder')
            ->where('tracking.status', OrderStatus::Accepted->value)
            ->reload(
                fn ($reloaded) => $reloaded
                    ->where('tracking.status', OrderStatus::Accepted->value)
                    ->missing('customerId'),
                only: 'tracking,orders',
            ));

    $this->actingAs($staff, 'staff')
        ->get('/admin/orders')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Orders')
            ->reload(
                fn ($reloaded) => $reloaded
                    ->where('orders.data.0.status', OrderStatus::Accepted->value)
                    ->missing('statusOptions'),
                only: 'orders',
            ));
});

it('passes realtime channel identifiers to customer tracking and staff notifications pages', function (): void {
    $customer = User::factory()->customer()->create();
    $order = Order::factory()->for($customer, 'customer')->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($customer)
        ->get('/track-order?order='.$order->id)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('customer/TrackOrder')
            ->where('customerId', $customer->id)
            ->where('tracking.id', $order->id));

    $this->actingAs($staff, 'staff')
        ->get('/admin/notifications')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Notifications')
            ->where('staffUserId', $staff->id));
});
