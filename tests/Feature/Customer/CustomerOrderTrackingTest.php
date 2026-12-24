<?php

use App\Domains\Delivery\Enums\DeliveryStatus;
use App\Domains\Delivery\Models\DeliveryAssignment;
use App\Domains\Delivery\Models\Rider;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('customer tracking returns only the authenticated customer order and safe tracking fields', function (): void {
    $customer = User::factory()->customer()->create();
    $otherCustomer = User::factory()->customer()->create();
    $order = Order::factory()->for($customer, 'customer')->create([
        'status' => OrderStatus::Dispatched,
        'customer_email' => 'private@example.test',
        'delivery_notes' => 'Private gate details',
    ]);
    $otherOrder = Order::factory()->for($otherCustomer, 'customer')->create();
    $token = $customer->createToken('tracking-test', ['customer:access'])->plainTextToken;

    $this->getJson(route('api.v1.customer.orders.tracking', $order))
        ->assertUnauthorized();

    $this->withToken($token)
        ->getJson(route('api.v1.customer.orders.tracking', $order))
        ->assertOk()
        ->assertJsonPath('tracking.order_number', $order->order_number)
        ->assertJsonPath('tracking.status', 'dispatched')
        ->assertJsonMissingPath('tracking.customer')
        ->assertJsonMissingPath('tracking.payment')
        ->assertJsonMissingPath('tracking.delivery.notes');

    $this->withToken($token)
        ->getJson(route('api.v1.customer.orders.tracking', $otherOrder))
        ->assertNotFound();
});

test('tracking keeps order states and timestamps in chronological order, including terminal states', function (): void {
    $customer = User::factory()->customer()->create();
    $order = Order::factory()->for($customer, 'customer')->create(['status' => OrderStatus::Cancelled]);
    $firstTime = Carbon::parse('2026-12-23 10:00:00');
    $secondTime = Carbon::parse('2026-12-23 10:15:00');
    $initialHistory = $order->statusHistory()->create([
        'from_status' => null,
        'to_status' => OrderStatus::PendingPayment,
    ]);
    $initialHistory->created_at = $firstTime;
    $initialHistory->save();
    $cancelHistory = $order->statusHistory()->create([
        'from_status' => OrderStatus::PendingPayment,
        'to_status' => OrderStatus::Cancelled,
    ]);
    $cancelHistory->created_at = $secondTime;
    $cancelHistory->save();
    $token = $customer->createToken('tracking-test', ['customer:access'])->plainTextToken;

    $this->withToken($token)
        ->getJson(route('api.v1.customer.orders.tracking', $order))
        ->assertOk()
        ->assertJsonPath('tracking.status', 'cancelled')
        ->assertJsonPath('tracking.status_label', 'Cancelled')
        ->assertJsonPath('tracking.timeline.0.status', 'pending_payment')
        ->assertJsonPath('tracking.timeline.0.occurred_at', $firstTime->toIso8601String())
        ->assertJsonPath('tracking.timeline.1.status', 'cancelled')
        ->assertJsonPath('tracking.timeline.1.occurred_at', $secondTime->toIso8601String())
        ->assertJsonPath('tracking.delivery.rider', null)
        ->assertJsonPath('tracking.delivery.estimated_delivery_at', null);
});

test('tracking reports each authoritative order state without changing its stored value', function (): void {
    $customer = User::factory()->customer()->create();
    $token = $customer->createToken('tracking-test', ['customer:access'])->plainTextToken;

    foreach (OrderStatus::cases() as $status) {
        $order = Order::factory()->for($customer, 'customer')->create(['status' => $status]);

        $this->withToken($token)
            ->getJson(route('api.v1.customer.orders.tracking', $order))
            ->assertOk()
            ->assertJsonPath('tracking.status', $status->value)
            ->assertJsonPath('tracking.status_label', $status->label());
    }
});

test('tracking reveals assigned rider and recorded estimate only when a current assignment exists', function (): void {
    $customer = User::factory()->customer()->create();
    $order = Order::factory()->for($customer, 'customer')->create([
        'status' => OrderStatus::RiderAssigned,
    ]);
    $rider = Rider::factory()->create([
        'name' => 'Tunde Ade',
        'phone' => '+234 801 234 5678',
    ]);
    $eta = Carbon::parse('2026-12-24 14:30:00');
    $assignment = DeliveryAssignment::factory()->for($order)->create([
        'rider_id' => $rider->id,
        'status' => DeliveryStatus::Assigned,
        'estimated_delivery_at' => null,
    ]);
    $assignment->histories()->create([
        'order_id' => $order->id,
        'actor_id' => $assignment->assigned_by,
        'to_rider_id' => $rider->id,
        'event' => 'assigned',
        'to_status' => DeliveryStatus::Assigned,
        'estimated_delivery_at' => null,
        'created_at' => Carbon::parse('2026-12-24 10:00:00'),
    ]);
    $orderHistory = $order->statusHistory()->create([
        'from_status' => OrderStatus::Packing,
        'to_status' => OrderStatus::RiderAssigned,
    ]);
    $orderHistory->created_at = Carbon::parse('2026-12-24 10:00:00');
    $orderHistory->save();
    $token = $customer->createToken('tracking-test', ['customer:access'])->plainTextToken;

    $this->withToken($token)
        ->getJson(route('api.v1.customer.orders.tracking', $order))
        ->assertOk()
        ->assertJsonPath('tracking.delivery.rider.name', 'Tunde Ade')
        ->assertJsonPath('tracking.delivery.rider.phone', '+234 801 234 5678')
        ->assertJsonPath('tracking.delivery.rider.whatsapp_url', 'https://wa.me/2348012345678')
        ->assertJsonPath('tracking.delivery.estimated_delivery_at', null)
        ->assertJsonPath('tracking.timeline.0.status', 'rider_assigned');

    $assignment->update(['estimated_delivery_at' => $eta]);

    $this->withToken($token)
        ->getJson(route('api.v1.customer.orders.tracking', $order))
        ->assertOk()
        ->assertJsonPath('tracking.delivery.estimated_delivery_at', $eta->toIso8601String());

    $assignment->update(['is_current' => false]);

    $this->withToken($token)
        ->getJson(route('api.v1.customer.orders.tracking', $order))
        ->assertOk()
        ->assertJsonPath('tracking.delivery.rider', null)
        ->assertJsonPath('tracking.delivery.estimated_delivery_at', null);
});

test('tracking adds delivery on-the-way progress after order status history without duplicate delivery transitions', function (): void {
    $customer = User::factory()->customer()->create();
    $order = Order::factory()->for($customer, 'customer')->create(['status' => OrderStatus::Dispatched]);
    $pendingAt = Carbon::parse('2026-12-24 09:00:00');
    $dispatchedAt = Carbon::parse('2026-12-24 10:00:00');
    $onTheWayAt = Carbon::parse('2026-12-24 10:15:00');
    $pendingHistory = $order->statusHistory()->create([
        'from_status' => null,
        'to_status' => OrderStatus::PendingPayment,
    ]);
    $pendingHistory->created_at = $pendingAt;
    $pendingHistory->save();
    $dispatchHistory = $order->statusHistory()->create([
        'from_status' => OrderStatus::RiderAssigned,
        'to_status' => OrderStatus::Dispatched,
    ]);
    $dispatchHistory->created_at = $dispatchedAt;
    $dispatchHistory->save();

    $assignment = DeliveryAssignment::factory()->for($order)->create([
        'status' => DeliveryStatus::OnTheWay,
        'on_the_way_at' => $onTheWayAt,
    ]);
    $deliveryHistory = $assignment->histories()->create([
        'order_id' => $order->id,
        'actor_id' => $assignment->assigned_by,
        'to_rider_id' => $assignment->rider_id,
        'event' => 'status_changed',
        'from_status' => DeliveryStatus::Dispatched,
        'to_status' => DeliveryStatus::OnTheWay,
    ]);
    $deliveryHistory->created_at = $onTheWayAt;
    $deliveryHistory->save();
    $token = $customer->createToken('tracking-test', ['customer:access'])->plainTextToken;

    $this->withToken($token)
        ->getJson(route('api.v1.customer.orders.tracking', $order))
        ->assertOk()
        ->assertJsonPath('tracking.timeline.0.status', 'pending_payment')
        ->assertJsonPath('tracking.timeline.0.occurred_at', $pendingAt->toIso8601String())
        ->assertJsonPath('tracking.timeline.1.status', 'dispatched')
        ->assertJsonPath('tracking.timeline.1.occurred_at', $dispatchedAt->toIso8601String())
        ->assertJsonPath('tracking.timeline.2.status', 'on_the_way')
        ->assertJsonPath('tracking.timeline.2.occurred_at', $onTheWayAt->toIso8601String())
        ->assertJsonCount(3, 'tracking.timeline');
});

test('customer web order list and tracking page are limited to owned orders', function (): void {
    $customer = User::factory()->customer()->create();
    $otherCustomer = User::factory()->customer()->create();
    $order = Order::factory()->for($customer, 'customer')->create();
    $otherOrder = Order::factory()->for($otherCustomer, 'customer')->create();

    $this->actingAs($customer, 'web')
        ->get(route('orders'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/Orders')
            ->has('orders', 1)
            ->where('orders.0.id', $order->id));

    $this->actingAs($customer, 'web')
        ->get(route('track-order', ['order' => $otherOrder->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/TrackOrder')
            ->has('orders', 1)
            ->where('tracking', null));

    $this->get(route('track-order', ['order' => $order->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/TrackOrder')
            ->where('tracking.id', $order->id));
});

test('tracking page renders safely for guests without exposing customer orders', function (): void {
    $customer = User::factory()->customer()->create();
    $order = Order::factory()->for($customer, 'customer')->create();

    $this->get(route('track-order', ['order' => $order->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customer/TrackOrder')
            ->has('orders', 0)
            ->where('tracking', null));
});
