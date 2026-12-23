<?php

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Actions\ReceiveInventoryBatch;
use App\Domains\Inventory\Actions\RecordPaidPreOrder;
use App\Domains\Inventory\Actions\ReleasePreOrder;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Enums\InventoryMovementType;
use App\Domains\Inventory\Enums\PreOrderReleaseOutcome;
use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Domains\Inventory\Models\PreOrder;
use App\Domains\Inventory\Models\PreOrderReleaseAudit;
use App\Domains\Inventory\Queries\ListOutstandingPreOrders;
use App\Domains\Inventory\Support\EnsureDefaultInventoryLocation;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Order\Models\OrderItem;
use App\Domains\Payment\Actions\VerifyBankTransfer;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\PaymentTransaction;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function preOrderVariation(string $name = 'Whole Chicken'): ProductVariation
{
    $product = Product::factory()->create([
        'category_id' => ProductCategory::factory(),
        'name' => $name,
        'is_published' => true,
    ]);

    return $product->variations()->create([
        'name' => '1kg pack',
        'slug' => '1kg-pack-'.$product->id,
        'sale_unit' => 'kg',
        'min_quantity' => '0.50',
        'max_quantity' => '20.00',
        'step_quantity' => '0.50',
        'is_active' => true,
        'sort_order' => 0,
    ]);
}

function preOrderBatch(ProductVariation $variation, string $quantity, array $attributes = []): InventoryBatch
{
    return InventoryBatch::factory()->create(array_merge([
        'inventory_location_id' => InventoryLocation::firstOrCreate(
            ['code' => 'IBADAN-MAIN'],
            ['name' => 'Ibadan Main Warehouse', 'city' => 'Ibadan', 'is_active' => true, 'is_default' => true],
        )->id,
        'product_variation_id' => $variation->id,
        'quantity_received' => $quantity,
        'on_hand_quantity' => $quantity,
        'status' => InventoryBatchStatus::Active,
        'expires_at' => null,
    ], $attributes));
}

function preOrderStaff(string $permission = 'orders.release-preorder'): User
{
    $staff = User::factory()->staff()->create();

    if ($permission !== '') {
        $permissionModel = Permission::query()->firstOrCreate(
            ['slug' => $permission],
            ['name' => ucfirst($permission)],
        );
        $role = Role::query()->create([
            'name' => 'Pre-order Staff',
            'slug' => 'preorder-staff-'.$staff->id.'-'.str()->random(4),
        ]);
        $role->permissions()->attach($permissionModel);
        $staff->roles()->attach($role);
    }

    return $staff->refresh();
}

test('verified payment queues linked pre-orders and final release accepts the order', function () {
    $customer = User::factory()->customer()->create();
    $variation = preOrderVariation();
    preOrderBatch($variation, '8.00');
    $preOrder = PreOrder::factory()->create([
        'product_variation_id' => $variation->id,
        'customer_id' => $customer->id,
        'requested_quantity' => '3.00',
    ]);
    $order = Order::factory()->create([
        'customer_id' => $customer->id,
        'is_pre_order' => true,
        'status' => OrderStatus::PendingPayment,
    ]);
    $order->items()->save(OrderItem::factory()->make([
        'product_id' => $variation->product_id,
        'product_variation_id' => $variation->id,
        'pre_order_id' => $preOrder->id,
        'is_pre_order' => true,
        'requested_quantity' => '3.00',
    ]));
    $payment = PaymentTransaction::factory()->create([
        'order_id' => $order->id,
        'customer_id' => $customer->id,
    ]);
    $staff = preOrderStaff('payments.verify');
    $releasePermission = Permission::query()->firstOrCreate(
        ['slug' => 'orders.release-preorder'],
        ['name' => 'Release pre-orders'],
    );
    $staff->roles()->firstOrFail()->permissions()->attach($releasePermission);

    app(VerifyBankTransfer::class)->handle($payment, $staff);

    expect($payment->refresh()->status)->toBe(PaymentStatus::Success)
        ->and($order->refresh()->status)->toBe(OrderStatus::PaymentConfirmed)
        ->and($preOrder->refresh()->status)->toBe(PreOrderStatus::AwaitingStock)
        ->and($preOrder->paid_at)->not->toBeNull();

    app(ReleasePreOrder::class)->handle($preOrder, $staff);

    expect($preOrder->refresh()->status)->toBe(PreOrderStatus::Released)
        ->and($order->refresh()->status)->toBe(OrderStatus::Accepted)
        ->and($order->statusHistory()->pluck('to_status')->all())->toBe([
            OrderStatus::PaymentConfirmed,
            OrderStatus::Accepted,
        ]);
});

test('only verified paid pre-orders enter the FIFO queue ordered by paid_at with id tie-breaking', function () {
    $chicken = preOrderVariation('Chicken');
    $beef = preOrderVariation('Beef');
    preOrderBatch($chicken, '12.00');
    preOrderBatch($beef, '4.00');

    $unpaid = PreOrder::factory()->create([
        'product_variation_id' => $chicken->id,
        'requested_quantity' => '1.00',
    ]);
    $paidWithStatus = PreOrder::factory()->create([
        'product_variation_id' => $chicken->id,
        'requested_quantity' => '1.00',
        'status' => PreOrderStatus::AwaitingPayment,
        'paid_at' => now()->subHours(5),
    ]);
    $earlier = PreOrder::factory()->paid(now()->subHours(3))->create([
        'product_variation_id' => $chicken->id,
        'requested_quantity' => '2.00',
    ]);
    $tieFirst = PreOrder::factory()->paid(now()->subHour())->create([
        'product_variation_id' => $beef->id,
        'requested_quantity' => '3.00',
    ]);
    $tieSecond = PreOrder::factory()->paid(now()->subHour())->create([
        'product_variation_id' => $chicken->id,
        'requested_quantity' => '2.00',
    ]);
    $newest = PreOrder::factory()->paid(now()->subMinutes(10))->create([
        'product_variation_id' => $chicken->id,
        'requested_quantity' => '15.00',
    ]);
    PreOrder::factory()->released()->create([
        'product_variation_id' => $chicken->id,
        'requested_quantity' => '1.00',
    ]);

    $rows = app(ListOutstandingPreOrders::class)->handle();

    expect(array_map(fn (array $row): int => $row['pre_order']->id, $rows))
        ->toBe([$earlier->id, $tieFirst->id, $tieSecond->id, $newest->id])
        ->and(array_column($rows, 'position'))->toBe([1, 2, 3, 4]);

    expect($rows[0])->toMatchArray([
        'requested_quantity' => '2.00',
        'usable_on_hand' => '12.00',
        'reserved_quantity' => '0.00',
        'available_quantity' => '12.00',
        'blocked_by_older_pre_order' => false,
        'can_release' => true,
    ])->and($rows[1])->toMatchArray([
        'requested_quantity' => '3.00',
        'usable_on_hand' => '4.00',
        'available_quantity' => '4.00',
        'can_release' => true,
    ])->and($rows[2])->toMatchArray([
        'blocked_by_older_pre_order' => true,
        'can_release' => false,
    ])->and($rows[3])->toMatchArray([
        'requested_quantity' => '15.00',
        'usable_on_hand' => '12.00',
        'available_quantity' => '12.00',
        'blocked_by_older_pre_order' => true,
        'can_release' => false,
    ]);

    expect($unpaid->isEligibleForQueue())->toBeFalse()
        ->and($paidWithStatus->isEligibleForQueue())->toBeFalse();
});

test('payment verification moves a pre-order into the queue exactly once', function () {
    $variation = preOrderVariation();
    $preOrder = PreOrder::factory()->create(['product_variation_id' => $variation->id]);
    $paidAt = now()->subMinutes(20)->startOfSecond();

    $entered = app(RecordPaidPreOrder::class)->handle($preOrder, $paidAt);

    expect($entered->status)->toBe(PreOrderStatus::AwaitingStock)
        ->and($entered->paid_at->timestamp)->toBe($paidAt->timestamp)
        ->and(app(RecordPaidPreOrder::class)->handle($entered, now())->paid_at->timestamp)->toBe($paidAt->timestamp);

    expect(fn () => app(RecordPaidPreOrder::class)->handle($preOrder, now()->addMinute()))
        ->toThrow(ValidationException::class);

    $released = PreOrder::factory()->released()->create(['product_variation_id' => $variation->id]);
    expect(fn () => app(RecordPaidPreOrder::class)->handle($released, now()))
        ->toThrow(ValidationException::class);
});

test('older paid pre-orders have FIFO priority at manual release and partial fulfilment is blocked', function () {
    $variation = preOrderVariation();
    $batch = preOrderBatch($variation, '6.00');
    $actor = preOrderStaff();

    $older = PreOrder::factory()->paid(now()->subHours(2))->create([
        'product_variation_id' => $variation->id,
        'requested_quantity' => '6.00',
    ]);
    $younger = PreOrder::factory()->paid(now()->subHour())->create([
        'product_variation_id' => $variation->id,
        'requested_quantity' => '2.00',
    ]);

    $release = app(ReleasePreOrder::class);

    expect(fn () => $release->handle($younger, $actor))->toThrow(ValidationException::class);
    expect($younger->refresh()->status)->toBe(PreOrderStatus::AwaitingStock)
        ->and(PreOrderReleaseAudit::query()->count())->toBe(0)
        ->and(InventoryMovement::query()->count())->toBe(0);

    $released = $release->handle($older, $actor);

    expect($released->status)->toBe(PreOrderStatus::Released)
        ->and($released->released_at)->not->toBeNull()
        ->and($released->released_by)->toBe($actor->id)
        ->and($batch->refresh()->on_hand_quantity)->toBe('0.00')
        ->and($batch->status)->toBe(InventoryBatchStatus::Depleted);

    $audit = PreOrderReleaseAudit::query()->firstOrFail();
    expect($audit->pre_order_id)->toBe($older->id)
        ->and($audit->recorded_by)->toBe($actor->id)
        ->and($audit->requested_quantity)->toBe('6.00')
        ->and($audit->usable_on_hand)->toBe('6.00')
        ->and($audit->available_quantity)->toBe('6.00')
        ->and($audit->outcome)->toBe(PreOrderReleaseOutcome::Released)
        ->and($audit->created_at)->not->toBeNull();

    $movement = InventoryMovement::query()->firstOrFail();
    expect($movement->type)->toBe(InventoryMovementType::PreOrderReleased)
        ->and($movement->quantity)->toBe('6.00')
        ->and($movement->quantity_before)->toBe('6.00')
        ->and($movement->quantity_after)->toBe('0.00')
        ->and($movement->reference_type)->toBe(PreOrder::class)
        ->and($movement->reference_id)->toBe($older->id)
        ->and($movement->recorded_by)->toBe($actor->id);

    expect(app(ListOutstandingPreOrders::class)->handle())->toHaveCount(1);
    expect(fn () => $release->handle($released, $actor))->not->toThrow(ValidationException::class);
    expect(InventoryMovement::query()->count())->toBe(1)
        ->and(PreOrderReleaseAudit::query()->count())->toBe(1);
});

test('partial receipts stay in general inventory, do not auto-release, and insufficient release attempts are audited', function () {
    $variation = preOrderVariation();
    $batch = preOrderBatch($variation, '3.00');
    $actor = preOrderStaff();
    $preOrder = PreOrder::factory()->paid(now()->subDay())->create([
        'product_variation_id' => $variation->id,
        'requested_quantity' => '6.00',
    ]);

    expect(fn () => app(ReleasePreOrder::class)->handle($preOrder, $actor))
        ->toThrow(ValidationException::class);

    $failed = PreOrderReleaseAudit::query()->firstOrFail();
    expect($failed->pre_order_id)->toBe($preOrder->id)
        ->and($failed->recorded_by)->toBe($actor->id)
        ->and($failed->requested_quantity)->toBe('6.00')
        ->and($failed->usable_on_hand)->toBe('3.00')
        ->and($failed->reserved_quantity)->toBe('0.00')
        ->and($failed->available_quantity)->toBe('3.00')
        ->and($failed->outcome)->toBe(PreOrderReleaseOutcome::InsufficientStock)
        ->and($failed->created_at)->not->toBeNull()
        ->and($preOrder->refresh()->status)->toBe(PreOrderStatus::AwaitingStock)
        ->and($batch->refresh()->on_hand_quantity)->toBe('3.00')
        ->and($batch->status)->toBe(InventoryBatchStatus::Active)
        ->and(InventoryMovement::query()->count())->toBe(0);

    app(ReceiveInventoryBatch::class)->handle($actor, [
        'product_variation_id' => $variation->id,
        'quantity_received' => '3.00',
        'supplier_name' => 'Supplier',
        'received_at' => now()->toDateTimeString(),
    ], app(EnsureDefaultInventoryLocation::class));

    expect($preOrder->refresh()->status)->toBe(PreOrderStatus::AwaitingStock)
        ->and(app(ListOutstandingPreOrders::class)->handle()[0]['usable_on_hand'])->toBe('6.00')
        ->and(app(ListOutstandingPreOrders::class)->handle()[0]['can_release'])->toBeTrue();

    $released = app(ReleasePreOrder::class)->handle($preOrder, $actor);

    expect($released->status)->toBe(PreOrderStatus::Released)
        ->and(PreOrderReleaseAudit::query()->latest('id')->first()->outcome)->toBe(PreOrderReleaseOutcome::Released)
        ->and(InventoryMovement::query()->where('type', InventoryMovementType::Received)->count())->toBe(1)
        ->and((float) InventoryMovement::query()->where('type', InventoryMovementType::PreOrderReleased)->sum('quantity'))->toBe(6.0);
});

test('manual release permission and active staff status are enforced on routes and in the domain action', function () {
    $variation = preOrderVariation();
    $batch = preOrderBatch($variation, '6.00');
    $preOrder = PreOrder::factory()->paid(now()->subHour())->create([
        'product_variation_id' => $variation->id,
        'requested_quantity' => '2.00',
    ]);

    $viewer = preOrderStaff('inventory.manage');

    $this->actingAs($viewer, 'staff')->get('/admin/pre-orders')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/PreOrders')
            ->where('canReleasePreOrders', false)
            ->has('preOrders', 1));

    $this->actingAs($viewer, 'staff')
        ->post('/admin/pre-orders/'.$preOrder->id.'/release')
        ->assertForbidden();

    $releaser = preOrderStaff();

    $this->actingAs($releaser, 'staff')->get('/admin/pre-orders')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/PreOrders')
            ->where('canReleasePreOrders', true));

    $this->actingAs($releaser, 'staff')
        ->post('/admin/pre-orders/'.$preOrder->id.'/release')
        ->assertRedirect('/admin/pre-orders');

    expect($preOrder->refresh()->status)->toBe(PreOrderStatus::Released)
        ->and($batch->refresh()->on_hand_quantity)->toBe('4.00')
        ->and(PreOrderReleaseAudit::query()->first()->recorded_by)->toBe($releaser->id);

    $customer = User::factory()->customer()->create();
    $inactive = User::factory()->staff()->inactive()->create();

    $next = PreOrder::factory()->paid(now()->subHour())->create([
        'product_variation_id' => $variation->id,
        'requested_quantity' => '1.00',
    ]);

    expect(fn () => app(ReleasePreOrder::class)->handle($next, $customer))->toThrow(ValidationException::class)
        ->and(fn () => app(ReleasePreOrder::class)->handle($next, $inactive))->toThrow(ValidationException::class)
        ->and($next->refresh()->status)->toBe(PreOrderStatus::AwaitingStock);
});

test('release re-checks stock under lock when stock changes concurrently between review and release', function () {
    $workDir = '/tmp/opencode/ff-preorder-'.getmypid();
    @mkdir($workDir, 0777, true);
    $databasePath = $workDir.'/preorder.sqlite';
    @unlink($databasePath);
    touch($databasePath);

    config([
        'database.connections.pre_concurrency' => [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
            'busy_timeout' => 10000,
            'transaction_mode' => 'IMMEDIATE',
        ],
    ]);

    DB::purge('pre_concurrency');
    Artisan::call('migrate', ['--database' => 'pre_concurrency', '--force' => true]);

    $connection = DB::connection('pre_concurrency');
    $now = now()->toDateTimeString();
    $locationId = $connection->table('inventory_locations')->insertGetId([
        'name' => 'Ibadan Main Warehouse', 'code' => 'IBADAN-MAIN', 'city' => 'Ibadan',
        'is_active' => 1, 'is_default' => 1, 'created_at' => $now, 'updated_at' => $now,
    ]);
    $categoryId = $connection->table('product_categories')->insertGetId([
        'name' => 'Chicken', 'slug' => 'chicken', 'is_active' => 1, 'sort_order' => 0,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $productId = $connection->table('products')->insertGetId([
        'category_id' => $categoryId, 'name' => 'Whole Chicken', 'slug' => 'whole-chicken',
        'storage_condition' => 'frozen', 'is_published' => 1, 'is_pre_order_eligible' => 0,
        'sort_order' => 0, 'created_at' => $now, 'updated_at' => $now,
    ]);
    $variationId = $connection->table('product_variations')->insertGetId([
        'product_id' => $productId, 'name' => '1kg pack', 'slug' => '1kg-pack',
        'sale_unit' => 'kg', 'min_quantity' => '0.50', 'max_quantity' => '20.00',
        'step_quantity' => '0.50', 'is_active' => 1, 'sort_order' => 0,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $batchId = $connection->table('inventory_batches')->insertGetId([
        'inventory_location_id' => $locationId,
        'product_variation_id' => $variationId,
        'batch_code' => 'BATCH-CONCURRENT-PREORDER',
        'supplier_name' => 'Supplier',
        'received_at' => $now,
        'quantity_received' => '10.00',
        'on_hand_quantity' => '10.00',
        'status' => 'active',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $actorId = $connection->table('users')->insertGetId([
        'name' => 'Release Admin',
        'email' => 'release-admin@example.com',
        'account_type' => 'staff',
        'is_active' => 1,
        'password' => 'secret',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $preOrderId = $connection->table('pre_orders')->insertGetId([
        'product_variation_id' => $variationId,
        'customer_name' => 'Pre-order Customer',
        'requested_quantity' => '6.00',
        'status' => 'awaiting_stock',
        'paid_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $root = base_path();
    $bootstrap = <<<PHP
require '{$root}/vendor/autoload.php';
\$app = require '{$root}/bootstrap/app.php';
\$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
config([
    'database.connections.sqlite.busy_timeout' => 10000,
    'database.connections.sqlite.transaction_mode' => 'IMMEDIATE',
]);
PHP;

    $releaseWorker = $workDir.'/release.php';
    file_put_contents($releaseWorker, "<?php\n".$bootstrap.<<<'PHP'
$job = json_decode(file_get_contents($argv[1]), true);
file_put_contents($job['ready_file'], 'ready');
while (! file_exists($job['go_file'])) {
    usleep(1000);
}
$review = app(App\Domains\Inventory\Queries\ListInventoryAvailability::class)->forVariation($job['variation_id']);
file_put_contents($job['review_file'], $review['available_quantity']);
try {
    $preOrder = App\Domains\Inventory\Models\PreOrder::findOrFail($job['pre_order_id']);
    $actor = App\Models\User::findOrFail($job['actor_id']);
    app(App\Domains\Inventory\Actions\ReleasePreOrder::class)->handle($preOrder, $actor);
    file_put_contents($job['result_file'], 'released');
} catch (Illuminate\Validation\ValidationException $e) {
    file_put_contents($job['result_file'], 'rejected');
} catch (Throwable $e) {
    file_put_contents($job['result_file'], 'error:'.get_class($e).':'.$e->getMessage());
}
PHP);

    $deductWorker = $workDir.'/deduct.php';
    file_put_contents($deductWorker, "<?php\n".$bootstrap.<<<'PHP'
$job = json_decode(file_get_contents($argv[1]), true);
file_put_contents($job['ready_file'], 'ready');
while (! file_exists($job['go_file'])) {
    usleep(1000);
}
try {
    Illuminate\Support\Facades\DB::transaction(function () use ($job): void {
        App\Domains\Catalog\Models\ProductVariation::query()
            ->whereKey($job['variation_id'])
            ->lockForUpdate()
            ->firstOrFail();
        app(App\Domains\Inventory\Actions\DeductUsableStock::class)->handle(
            $job['variation_id'],
            '6.00',
            App\Domains\Inventory\Enums\InventoryMovementType::AdjustmentDecrease,
            'concurrent-test',
            1,
        );
    });
    file_put_contents($job['result_file'], 'deducted');
} catch (Illuminate\Validation\ValidationException $e) {
    file_put_contents($job['result_file'], 'rejected');
} catch (Throwable $e) {
    file_put_contents($job['result_file'], 'error:'.get_class($e).':'.$e->getMessage());
}
PHP);

    $goFile = $workDir.'/go';
    $jobs = [
        'release' => [
            'script' => $releaseWorker,
            'variation_id' => $variationId,
            'pre_order_id' => $preOrderId,
            'actor_id' => $actorId,
            'ready_file' => $workDir.'/ready-release',
            'go_file' => $goFile,
            'result_file' => $workDir.'/result-release',
            'review_file' => $workDir.'/review-release',
        ],
        'deduct' => [
            'script' => $deductWorker,
            'variation_id' => $variationId,
            'ready_file' => $workDir.'/ready-deduct',
            'go_file' => $goFile,
            'result_file' => $workDir.'/result-deduct',
        ],
    ];

    $processes = [];
    $pipesByJob = [];

    foreach ($jobs as $name => $job) {
        $jobFile = $workDir.'/job-'.$name.'.json';
        file_put_contents($jobFile, json_encode($job));
        $jobs[$name]['job_file'] = $jobFile;

        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $processes[$name] = proc_open(
            [PHP_BINARY, $job['script'], $jobFile],
            $descriptors,
            $pipes,
            $root,
            array_merge(getenv(), ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $databasePath, 'APP_ENV' => 'testing']),
        );
        $pipesByJob[$name] = $pipes;
    }

    $deadline = microtime(true) + 15;
    while (microtime(true) < $deadline) {
        if (file_exists($jobs['release']['ready_file']) && file_exists($jobs['deduct']['ready_file'])) {
            break;
        }
        usleep(10000);
    }

    expect(file_exists($jobs['release']['ready_file']))->toBeTrue()
        ->and(file_exists($jobs['deduct']['ready_file']))->toBeTrue();

    touch($goFile);

    while (microtime(true) < $deadline) {
        if (file_exists($jobs['release']['result_file']) && file_exists($jobs['deduct']['result_file'])) {
            break;
        }
        usleep(10000);
    }

    foreach ($processes as $name => $process) {
        foreach ($pipesByJob[$name] as $pipe) {
            fclose($pipe);
        }
        proc_close($process);
    }

    $releaseResult = trim((string) file_get_contents($jobs['release']['result_file']));
    $deductResult = trim((string) file_get_contents($jobs['deduct']['result_file']));
    $review = trim((string) file_get_contents($jobs['release']['review_file']));

    expect($review)->toBe('10.00')
        ->and([$releaseResult, $deductResult])->toContain('rejected')
        ->and(in_array('released', [$releaseResult, $deductResult], true) || in_array('deducted', [$releaseResult, $deductResult], true))->toBeTrue()
        ->and((float) $connection->table('inventory_batches')->where('id', $batchId)->value('on_hand_quantity'))->toBe(4.0)
        ->and($connection->table('inventory_movements')->count())->toBe(1)
        ->and($connection->table('pre_order_release_audits')->count())->toBe(1)
        ->and($connection->table('pre_orders')->where('id', $preOrderId)->value('status'))
        ->toBe($releaseResult === 'released' ? 'released' : 'awaiting_stock');
});
