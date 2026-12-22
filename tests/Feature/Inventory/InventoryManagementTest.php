<?php

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Enums\InventoryMovementType;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

function inventoryStaff(string $permission = 'inventory.manage'): User
{
    $staff = User::factory()->staff()->create();
    $permissionModel = Permission::query()->firstOrCreate(
        ['slug' => $permission],
        ['name' => ucfirst($permission)],
    );
    $role = Role::query()->create(['name' => 'Inventory Staff', 'slug' => 'inventory-staff-'.$staff->id.'-'.str()->random(4)]);
    $role->permissions()->attach($permissionModel);
    $staff->roles()->attach($role);

    return $staff->refresh();
}

function inventoryVariation(): ProductVariation
{
    $product = Product::factory()->create([
        'category_id' => ProductCategory::factory(),
        'name' => 'Whole Chicken',
    ]);

    return $product->variations()->create([
        'name' => '1kg pack',
        'slug' => '1kg-pack',
        'sale_unit' => 'kg',
        'min_quantity' => '0.50',
        'max_quantity' => '20.00',
        'step_quantity' => '0.50',
        'is_active' => true,
        'sort_order' => 0,
    ]);
}

test('authorized staff can receive stock and a traceable opening movement is created', function () {
    $staff = inventoryStaff();
    $variation = inventoryVariation();
    $receivedAt = Carbon::parse('2026-12-22 10:00:00');

    $this->actingAs($staff, 'staff')
        ->post(route('admin.inventory.receipts.store'), [
            'product_variation_id' => $variation->id,
            'supplier_name' => 'Ibadan Cold Store',
            'received_at' => $receivedAt->toDateTimeString(),
            'quantity_received' => '12.50',
            'expires_at' => '2027-01-10',
            'processed_at' => '2026-12-20',
            'frozen_at' => '2026-12-20',
            'notes' => 'Morning delivery',
        ])
        ->assertRedirect(route('admin.inventory'))
        ->assertSessionHas('status', 'Stock receipt recorded.');

    $this->assertDatabaseCount('inventory_locations', 1);
    $location = InventoryLocation::query()->firstOrFail();
    expect($location->code)->toBe('IBADAN-MAIN')
        ->and($location->city)->toBe('Ibadan')
        ->and($location->is_default)->toBeTrue();

    $batch = InventoryBatch::query()->firstOrFail();
    expect($batch->supplier_name)->toBe('Ibadan Cold Store')
        ->and($batch->received_by)->toBe($staff->id)
        ->and($batch->inventory_location_id)->toBe($location->id)
        ->and($batch->product_variation_id)->toBe($variation->id)
        ->and($batch->quantity_received)->toBe('12.50')
        ->and($batch->on_hand_quantity)->toBe('12.50')
        ->and($batch->status)->toBe(InventoryBatchStatus::Active)
        ->and($batch->expires_at?->toDateString())->toBe('2027-01-10')
        ->and($batch->receipt)->not->toBeNull();

    $movement = InventoryMovement::query()->firstOrFail();
    expect($movement->type)->toBe(InventoryMovementType::Received)
        ->and($movement->quantity)->toBe('12.50')
        ->and($movement->quantity_before)->toBe('0.00')
        ->and($movement->quantity_after)->toBe('12.50')
        ->and($movement->recorded_by)->toBe($staff->id)
        ->and($movement->inventory_batch_id)->toBe($batch->id)
        ->and($movement->reference_type)->toBe($batch->receipt::class)
        ->and($movement->reference_id)->toBe($batch->inventory_receipt_id)
        ->and($movement->recorded_at->equalTo($receivedAt))->toBeTrue();
});

test('receiving requires an authorized active staff actor', function () {
    $variation = inventoryVariation();
    $payload = [
        'product_variation_id' => $variation->id,
        'supplier_name' => 'Supplier',
        'received_at' => now()->toDateTimeString(),
        'quantity_received' => '5.00',
    ];

    $this->post(route('admin.inventory.receipts.store'), $payload)
        ->assertRedirect(route('admin.login'));

    $this->actingAs(User::factory()->customer()->create(), 'web')
        ->post(route('admin.inventory.receipts.store'), $payload)
        ->assertRedirect(route('admin.login'));

    $this->actingAs(User::factory()->staff()->create(), 'staff')
        ->post(route('admin.inventory.receipts.store'), $payload)
        ->assertForbidden();

    $inactive = inventoryStaff();
    $inactive->forceFill(['is_active' => false])->save();
    $this->actingAs($inactive, 'staff')
        ->post(route('admin.inventory.receipts.store'), $payload)
        ->assertForbidden();

    expect(InventoryBatch::query()->count())->toBe(0)
        ->and(InventoryMovement::query()->count())->toBe(0);
});

test('adjustments create traceable movements and cannot make quantity negative', function () {
    $staff = inventoryStaff();
    $variation = inventoryVariation();

    $this->actingAs($staff, 'staff')->post(route('admin.inventory.receipts.store'), [
        'product_variation_id' => $variation->id,
        'supplier_name' => 'Supplier',
        'received_at' => now()->toDateTimeString(),
        'quantity_received' => '10.00',
    ])->assertRedirect();

    $batch = InventoryBatch::query()->firstOrFail();

    $this->actingAs($staff, 'staff')
        ->post(route('admin.inventory.batches.adjustments.store', $batch), [
            'type' => InventoryMovementType::Damaged->value,
            'quantity' => '3.00',
            'notes' => 'Torn pack',
        ])
        ->assertRedirect(route('admin.inventory'))
        ->assertSessionHas('status', 'Inventory adjustment recorded.');

    $batch->refresh();
    expect($batch->on_hand_quantity)->toBe('7.00')
        ->and($batch->status)->toBe(InventoryBatchStatus::Active);

    $this->actingAs($staff, 'staff')
        ->from(route('admin.inventory'))
        ->post(route('admin.inventory.batches.adjustments.store', $batch), [
            'type' => InventoryMovementType::AdjustmentDecrease->value,
            'quantity' => '999.00',
        ])
        ->assertRedirect(route('admin.inventory'))
        ->assertSessionHasErrors('quantity');

    $batch->refresh();
    expect($batch->on_hand_quantity)->toBe('7.00');
    expect(InventoryMovement::query()->where('inventory_batch_id', $batch->id)->count())->toBe(2);
});

test('damaged and expired quantities are excluded from usable stock and totals reconcile from movements', function () {
    $staff = inventoryStaff();
    $variation = inventoryVariation();

    $this->actingAs($staff, 'staff')->post(route('admin.inventory.receipts.store'), [
        'product_variation_id' => $variation->id,
        'supplier_name' => 'Supplier A',
        'received_at' => now()->subDay()->toDateTimeString(),
        'quantity_received' => '10.00',
    ])->assertRedirect();

    $batch = InventoryBatch::query()->firstOrFail();

    $this->actingAs($staff, 'staff')->post(route('admin.inventory.batches.adjustments.store', $batch), [
        'type' => InventoryMovementType::Damaged->value,
        'quantity' => '2.00',
    ])->assertRedirect();

    $this->actingAs($staff, 'staff')->post(route('admin.inventory.batches.adjustments.store', $batch), [
        'type' => InventoryMovementType::Expired->value,
        'quantity' => '1.00',
    ])->assertRedirect();

    $batch->refresh();
    expect($batch->on_hand_quantity)->toBe('7.00')
        ->and($batch->status)->toBe(InventoryBatchStatus::Expired)
        ->and($batch->usableOnHand())->toBe('0.00');

    // Reconcile: received - sum(outgoing movements) = on_hand.
    $received = (float) InventoryMovement::query()->where('inventory_batch_id', $batch->id)->where('type', InventoryMovementType::Received->value)->sum('quantity');
    $outgoing = (float) InventoryMovement::query()->where('inventory_batch_id', $batch->id)->whereIn('type', [
        InventoryMovementType::AdjustmentDecrease->value,
        InventoryMovementType::Damaged->value,
        InventoryMovementType::Expired->value,
    ])->sum('quantity');
    $incomingAdjustments = (float) InventoryMovement::query()->where('inventory_batch_id', $batch->id)->where('type', InventoryMovementType::AdjustmentIncrease->value)->sum('quantity');

    expect(round($received + $incomingAdjustments - $outgoing, 2))->toBe((float) $batch->on_hand_quantity);
});

test('inventory admin page renders stock, batches and movement history for staff', function () {
    $staff = inventoryStaff();
    $variation = inventoryVariation();

    $this->actingAs($staff, 'staff')->post(route('admin.inventory.receipts.store'), [
        'product_variation_id' => $variation->id,
        'supplier_name' => 'Supplier',
        'received_at' => now()->toDateTimeString(),
        'quantity_received' => '4.00',
    ])->assertRedirect();

    $this->actingAs($staff, 'staff')
        ->get(route('admin.inventory'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Inventory')
            ->where('location.city', 'Ibadan')
            ->where('canManageInventory', true)
            ->has('batches', 1)
            ->has('movements', 1)
            ->has('stockSummary', 1)
            ->where('stockSummary.0.is_low_stock', true)
            ->where('batches.0.supplier_name', 'Supplier'));
});

test('invalid receipt data is rejected', function () {
    $staff = inventoryStaff();
    $variation = inventoryVariation();

    $this->actingAs($staff, 'staff')
        ->from(route('admin.inventory'))
        ->post(route('admin.inventory.receipts.store'), [
            'product_variation_id' => $variation->id,
            'supplier_name' => '',
            'received_at' => '',
            'quantity_received' => '0',
        ])
        ->assertRedirect(route('admin.inventory'))
        ->assertSessionHasErrors(['supplier_name', 'received_at', 'quantity_received']);

    expect(InventoryBatch::query()->count())->toBe(0);
});
