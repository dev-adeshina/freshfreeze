<?php

use App\Domains\Delivery\Models\Rider;
use App\Domains\Fulfillment\Models\FulfillmentItemRecord;
use App\Domains\Fulfillment\Models\FulfillmentMeasurement;
use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Inventory\Models\PreOrder;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

function fulfillmentStaff(string $permission = 'orders.manage'): User
{
    $staff = User::factory()->staff()->create();
    $role = Role::query()->create(['name' => 'Fulfilment '.uniqid(), 'slug' => 'fulfilment-'.uniqid()]);
    $permissionRecord = Permission::query()->firstOrCreate(
        ['slug' => $permission],
        ['name' => 'Manage fulfilment'],
    );
    $role->permissions()->sync([$permissionRecord->id]);
    $staff->roles()->sync([$role->id]);

    return $staff;
}

function fulfilmentPayment(Order $order): PaymentTransaction
{
    return PaymentTransaction::factory()->for($order)->create([
        'customer_id' => $order->customer_id,
        'status' => PaymentStatus::Success,
    ]);
}

it('queues only eligible paid orders and excludes unreleased pre-orders', function (): void {
    $staff = fulfillmentStaff();
    $eligible = Order::factory()->create(['status' => OrderStatus::Accepted]);
    fulfilmentPayment($eligible);
    OrderItem::factory()->for($eligible)->create();

    $unpaid = Order::factory()->create(['status' => OrderStatus::Accepted]);
    OrderItem::factory()->for($unpaid)->create();

    $preOrder = Order::factory()->create([
        'status' => OrderStatus::Accepted,
        'is_pre_order' => true,
    ]);
    fulfilmentPayment($preOrder);
    $preOrderRecord = PreOrder::factory()->create(['status' => PreOrderStatus::AwaitingStock]);
    OrderItem::factory()->for($preOrder)->create([
        'is_pre_order' => true,
        'pre_order_id' => $preOrderRecord->id,
    ]);

    $this->actingAs($staff, 'staff')
        ->get(route('admin.fulfilment'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Fulfilment')
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $eligible->id)
            ->where('orders.data.0.items.0.state', 'to_pick'));
});

it('records each measurement attempt and requires an exact latest measurement before packing and delivery handoff', function (): void {
    $staff = fulfillmentStaff();
    $deliveryPermission = Permission::query()->firstOrCreate(
        ['slug' => 'delivery.manage'],
        ['name' => 'Manage delivery'],
    );
    $staff->roles()->firstOrFail()->permissions()->attach($deliveryPermission);
    $order = Order::factory()->create(['status' => OrderStatus::Picking]);
    fulfilmentPayment($order);
    $item = OrderItem::factory()->for($order)->create([
        'requested_quantity' => '2.00',
        'unit_price_kobo' => 650000,
        'line_total_kobo' => 1300000,
    ]);

    $this->actingAs($staff, 'staff')
        ->post(route('admin.fulfilment.items.pick', $item))
        ->assertRedirect();
    expect(FulfillmentItemRecord::query()->where('order_item_id', $item->id)->value('picked_by'))
        ->toBe($staff->id);

    $this->actingAs($staff, 'staff')
        ->post(route('admin.orders.status', $order), ['status' => OrderStatus::Weighing->value])
        ->assertRedirect();

    $this->actingAs($staff, 'staff')
        ->post(route('admin.fulfilment.items.measurements.store', $item), ['measured_quantity' => '2.001'])
        ->assertSessionHasErrors('measured_quantity');

    foreach (['1.99', '2.01'] as $quantity) {
        $this->actingAs($staff, 'staff')
            ->post(route('admin.fulfilment.items.measurements.store', $item), ['measured_quantity' => $quantity])
            ->assertRedirect();
    }

    $this->actingAs($staff, 'staff')
        ->post(route('admin.orders.status', $order), ['status' => OrderStatus::Packing->value])
        ->assertSessionHasErrors('status');
    $this->actingAs($staff, 'staff')
        ->post(route('admin.fulfilment.items.pack', $item))
        ->assertSessionHasErrors('item');

    $this->actingAs($staff, 'staff')
        ->post(route('admin.fulfilment.items.measurements.store', $item), ['measured_quantity' => '2.00'])
        ->assertRedirect();

    $this->actingAs($staff, 'staff')
        ->post(route('admin.orders.status', $order), ['status' => OrderStatus::Packing->value])
        ->assertRedirect();
    $this->actingAs($staff, 'staff')
        ->post(route('admin.fulfilment.items.pack', $item))
        ->assertRedirect();
    $this->actingAs($staff, 'staff')
        ->post(route('admin.delivery.orders.riders.assign', $order), ['rider_id' => Rider::factory()->create()->id])
        ->assertRedirect();

    expect(FulfillmentMeasurement::query()->count())->toBe(3)
        ->and(FulfillmentMeasurement::query()->orderBy('id')->get()->pluck('measured_quantity')->all())->toBe(['1.99', '2.01', '2.00'])
        ->and(FulfillmentMeasurement::query()->pluck('recorded_by')->unique()->all())->toBe([$staff->id])
        ->and(FulfillmentMeasurement::query()->whereNull('created_at')->exists())->toBeFalse()
        ->and($item->refresh()->requested_quantity)->toBe('2.00')
        ->and($item->unit_price_kobo)->toBe(650000)
        ->and($item->line_total_kobo)->toBe(1300000)
        ->and($order->refresh()->status)->toBe(OrderStatus::RiderAssigned)
        ->and($order->total_kobo)->toBe(800000)
        ->and(FulfillmentItemRecord::query()->where('order_item_id', $item->id)->value('packed_by'))->toBe($staff->id);
});

it('requires picked items before weighing and denies fulfillment actions without order permission', function (): void {
    $staff = fulfillmentStaff();
    $viewer = User::factory()->staff()->create();
    $order = Order::factory()->create(['status' => OrderStatus::Picking]);
    fulfilmentPayment($order);
    $item = OrderItem::factory()->for($order)->create();
    $unpaidOrder = Order::factory()->create(['status' => OrderStatus::Picking]);
    $unpaidItem = OrderItem::factory()->for($unpaidOrder)->create();

    $this->actingAs($staff, 'staff')
        ->post(route('admin.orders.status', $order), ['status' => OrderStatus::Weighing->value])
        ->assertSessionHasErrors('status');

    $this->actingAs($viewer, 'staff')
        ->post(route('admin.fulfilment.items.pick', $item))
        ->assertForbidden();

    $this->actingAs($staff, 'staff')
        ->post(route('admin.fulfilment.items.pick', $unpaidItem))
        ->assertSessionHasErrors('item');

    expect(FulfillmentItemRecord::query()->count())->toBe(0);
});
