<?php

use App\Domains\Delivery\Enums\DeliveryStatus;
use App\Domains\Delivery\Models\DeliveryAssignment;
use App\Domains\Delivery\Models\Rider;
use App\Domains\Fulfillment\Models\FulfillmentItemRecord;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function deliveryManagementStaff(bool $withPermission = true): User
{
    $staff = User::factory()->staff()->create();

    if ($withPermission) {
        $permission = Permission::query()->firstOrCreate(
            ['slug' => 'delivery.manage'],
            ['name' => 'Manage delivery'],
        );
        $role = Role::query()->create([
            'name' => 'Delivery Manager '.$staff->id,
            'slug' => 'delivery-manager-'.$staff->id.'-'.str()->random(4),
        ]);
        $role->permissions()->attach($permission);
        $staff->roles()->attach($role);
    }

    return $staff->refresh();
}

function packedDeliveryOrder(User $packer, bool $isPaid = true, bool $isPacked = true): Order
{
    $order = Order::factory()->create(['status' => OrderStatus::Packing]);

    if ($isPaid) {
        PaymentTransaction::factory()->create([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'status' => PaymentStatus::Success,
        ]);
    }

    $item = OrderItem::factory()->for($order)->create();

    if ($isPacked) {
        FulfillmentItemRecord::query()->create([
            'order_item_id' => $item->id,
            'packed_by' => $packer->id,
            'packed_at' => now(),
        ]);
    }

    return $order;
}

test('delivery managers maintain external rider records without creating staff accounts', function () {
    $manager = deliveryManagementStaff();
    $viewer = deliveryManagementStaff(false);

    $this->actingAs($manager, 'staff')
        ->post(route('admin.riders.store'), [
            'name' => 'Tunde Ade',
            'phone' => '+2348012345678',
            'operational_notes' => 'Prefers evening deliveries.',
        ])
        ->assertRedirect(route('admin.delivery.index'));

    $rider = Rider::query()->where('phone', '+2348012345678')->firstOrFail();
    expect($rider->is_active)->toBeTrue()
        ->and($rider->operational_notes)->toBe('Prefers evening deliveries.')
        ->and(User::query()->where('phone', $rider->phone)->exists())->toBeFalse();

    $this->actingAs($manager, 'staff')
        ->put(route('admin.riders.update', $rider), [
            'name' => 'Tunde Ade',
            'phone' => '+2348012345678',
            'operational_notes' => null,
            'is_active' => '0',
        ])
        ->assertRedirect(route('admin.delivery.index'));

    expect($rider->fresh()->is_active)->toBeFalse()
        ->and($rider->fresh()->operational_notes)->toBeNull();

    $this->actingAs($viewer, 'staff')
        ->post(route('admin.riders.store'), [
            'name' => 'Unauthorised Rider',
            'phone' => '+2348099999999',
        ])
        ->assertForbidden();
});

test('delivery manager assigns a packed paid order and progresses delivery in order', function () {
    $manager = deliveryManagementStaff();
    $rider = Rider::factory()->create();
    $order = packedDeliveryOrder($manager);
    $eta = now()->addHours(4)->startOfMinute();

    $this->actingAs($manager, 'staff')
        ->post(route('admin.delivery.orders.riders.assign', $order), [
            'rider_id' => $rider->id,
            'estimated_delivery_at' => $eta->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect(route('admin.delivery.index'));

    $assignment = DeliveryAssignment::query()->where('order_id', $order->id)->firstOrFail();
    expect($assignment->status)->toBe(DeliveryStatus::Assigned)
        ->and($assignment->rider_id)->toBe($rider->id)
        ->and($assignment->assigned_by)->toBe($manager->id)
        ->and($assignment->estimated_delivery_at?->format('Y-m-d H:i'))->toBe($eta->format('Y-m-d H:i'))
        ->and($order->refresh()->status)->toBe(OrderStatus::RiderAssigned);

    $this->actingAs($manager, 'staff')
        ->post(route('admin.delivery.assignments.status', $assignment), ['status' => DeliveryStatus::Dispatched->value])
        ->assertRedirect(route('admin.delivery.index'));
    expect($assignment->refresh()->status)->toBe(DeliveryStatus::Dispatched)
        ->and($order->refresh()->status)->toBe(OrderStatus::Dispatched);

    $this->actingAs($manager, 'staff')
        ->post(route('admin.delivery.assignments.status', $assignment), ['status' => DeliveryStatus::OnTheWay->value])
        ->assertRedirect(route('admin.delivery.index'));
    expect($assignment->refresh()->status)->toBe(DeliveryStatus::OnTheWay)
        ->and($order->refresh()->status)->toBe(OrderStatus::Dispatched);

    $this->actingAs($manager, 'staff')
        ->post(route('admin.delivery.assignments.status', $assignment), ['status' => DeliveryStatus::Delivered->value])
        ->assertRedirect(route('admin.delivery.index'));

    expect($assignment->refresh()->status)->toBe(DeliveryStatus::Delivered)
        ->and($assignment->delivered_at)->not->toBeNull()
        ->and($order->refresh()->status)->toBe(OrderStatus::Delivered)
        ->and($assignment->histories()->count())->toBe(4);

    $this->actingAs($manager, 'staff')
        ->get(route('admin.delivery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Delivery')
            ->where('riders.0.completed_deliveries_count', 1));
});

test('delivery assignment rejects unpaid and unpacked orders and inactive riders', function () {
    $manager = deliveryManagementStaff();
    $rider = Rider::factory()->create();
    $inactiveRider = Rider::factory()->create(['is_active' => false]);
    $unpaidOrder = packedDeliveryOrder($manager, isPaid: false);
    $unpackedOrder = packedDeliveryOrder($manager, isPacked: false);

    $this->actingAs($manager, 'staff')
        ->post(route('admin.delivery.orders.riders.assign', $unpaidOrder), ['rider_id' => $rider->id])
        ->assertSessionHasErrors('order');

    $this->actingAs($manager, 'staff')
        ->post(route('admin.delivery.orders.riders.assign', $unpackedOrder), ['rider_id' => $rider->id])
        ->assertSessionHasErrors('order');

    $this->actingAs($manager, 'staff')
        ->post(route('admin.delivery.orders.riders.assign', $unpackedOrder), ['rider_id' => $inactiveRider->id])
        ->assertSessionHasErrors('rider_id');

    expect(DeliveryAssignment::query()->exists())->toBeFalse()
        ->and($unpaidOrder->refresh()->status)->toBe(OrderStatus::Packing)
        ->and($unpackedOrder->refresh()->status)->toBe(OrderStatus::Packing);
});

test('dispatch rejects an order when an item is no longer packed', function () {
    $manager = deliveryManagementStaff();
    $order = packedDeliveryOrder($manager);
    $rider = Rider::factory()->create();

    $this->actingAs($manager, 'staff')
        ->post(route('admin.delivery.orders.riders.assign', $order), ['rider_id' => $rider->id])
        ->assertRedirect();
    $assignment = DeliveryAssignment::query()->where('order_id', $order->id)->firstOrFail();
    $item = $order->items()->firstOrFail();
    $item->fulfillmentRecord()->update(['packed_at' => null]);

    $this->actingAs($manager, 'staff')
        ->post(route('admin.delivery.assignments.status', $assignment), ['status' => DeliveryStatus::Dispatched->value])
        ->assertSessionHasErrors('status');

    expect($assignment->refresh()->status)->toBe(DeliveryStatus::Assigned)
        ->and($order->refresh()->status)->toBe(OrderStatus::RiderAssigned);
});

test('rider reassignment is retained and delivery status cannot skip progression', function () {
    $manager = deliveryManagementStaff();
    $firstRider = Rider::factory()->create();
    $replacementRider = Rider::factory()->create();
    $order = packedDeliveryOrder($manager);

    $this->actingAs($manager, 'staff')
        ->post(route('admin.delivery.orders.riders.assign', $order), ['rider_id' => $firstRider->id])
        ->assertRedirect();
    $originalAssignment = DeliveryAssignment::query()->where('order_id', $order->id)->firstOrFail();

    $this->actingAs($manager, 'staff')
        ->post(route('admin.delivery.orders.riders.assign', $order), [
            'rider_id' => $replacementRider->id,
            'estimated_delivery_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect();

    $currentAssignment = DeliveryAssignment::query()->where('order_id', $order->id)->where('is_current', true)->firstOrFail();
    expect(DeliveryAssignment::query()->where('order_id', $order->id)->count())->toBe(2)
        ->and($originalAssignment->fresh()->is_current)->toBeFalse()
        ->and($currentAssignment->rider_id)->toBe($replacementRider->id)
        ->and($currentAssignment->histories()->latest('id')->value('event'))->toBe('reassigned');

    $this->actingAs($manager, 'staff')
        ->post(route('admin.delivery.assignments.status', $currentAssignment), ['status' => DeliveryStatus::Delivered->value])
        ->assertSessionHasErrors('status');

    expect($currentAssignment->refresh()->status)->toBe(DeliveryStatus::Assigned)
        ->and($order->refresh()->status)->toBe(OrderStatus::RiderAssigned);
});

test('delivery queue requires delivery permission and shows only paid packed orders', function () {
    $manager = deliveryManagementStaff();
    $viewer = deliveryManagementStaff(false);
    $eligibleOrder = packedDeliveryOrder($manager);
    packedDeliveryOrder($manager, isPacked: false);
    packedDeliveryOrder($manager, isPaid: false);

    $this->actingAs($viewer, 'staff')
        ->get(route('admin.delivery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('canManageDelivery', false));

    $this->actingAs($manager, 'staff')
        ->get(route('admin.delivery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Delivery')
            ->has('deliveryQueue.data', 1)
            ->where('deliveryQueue.data.0.id', $eligibleOrder->id));
});
