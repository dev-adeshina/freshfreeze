<?php

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductCategory;
use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Actions\ConfirmInventoryReservation;
use App\Domains\Inventory\Actions\ExpireActiveInventoryReservations;
use App\Domains\Inventory\Actions\ExpireInventoryReservation;
use App\Domains\Inventory\Actions\ReleaseInventoryReservation;
use App\Domains\Inventory\Actions\ReserveInventoryForPayment;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Enums\InventoryMovementType;
use App\Domains\Inventory\Enums\InventoryReservationStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Inventory\Models\InventoryMovement;
use App\Domains\Inventory\Models\InventoryReservation;
use App\Domains\Inventory\Queries\ListInventoryAvailability;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

function reservationVariation(string $name = 'Whole Chicken'): ProductVariation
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

function reservationBatch(ProductVariation $variation, string $quantity, array $attributes = []): InventoryBatch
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

function reserveStock(string $checkoutKey, ProductVariation $variation, string $quantity, ?CarbonInterface $expiresAt = null, ?string $referenceType = null, ?int $referenceId = null): Collection
{
    return app(ReserveInventoryForPayment::class)->handle(
        $checkoutKey,
        [['product_variation_id' => $variation->id, 'quantity' => $quantity]],
        $expiresAt,
        $referenceType,
        $referenceId,
    );
}

test('availability is calculated from usable batches and active unexpired reservations only', function () {
    $variation = reservationVariation();

    reservationBatch($variation, '10.00');
    reservationBatch($variation, '3.00', ['status' => InventoryBatchStatus::Expired]);
    reservationBatch($variation, '2.00', ['expires_at' => now()->subDay()->toDateString()]);
    reservationBatch($variation, '4.00', ['status' => InventoryBatchStatus::Depleted]);

    reserveStock('checkout-active', $variation, '4.00');
    InventoryReservation::factory()->create([
        'inventory_location_id' => InventoryLocation::first()->id,
        'product_variation_id' => $variation->id,
        'quantity' => '3.00',
        'status' => InventoryReservationStatus::Active,
        'expires_at' => now()->subMinute(),
    ]);
    InventoryReservation::factory()->create([
        'inventory_location_id' => InventoryLocation::first()->id,
        'product_variation_id' => $variation->id,
        'quantity' => '5.00',
        'status' => InventoryReservationStatus::Released,
    ]);

    $availability = app(ListInventoryAvailability::class)->forVariation($variation->id);

    expect($availability)->toBe([
        'usable_on_hand' => '10.00',
        'reserved_quantity' => '4.00',
        'available_quantity' => '6.00',
        'in_stock' => true,
    ]);
});

test('reservations are idempotent and cannot exceed available stock', function () {
    $variation = reservationVariation();
    reservationBatch($variation, '10.00');

    $first = reserveStock('checkout-1', $variation, '6.00');
    expect($first)->toHaveCount(1)
        ->and($first->first()->status)->toBe(InventoryReservationStatus::Active)
        ->and(app(ListInventoryAvailability::class)->forVariation($variation->id)['available_quantity'])->toBe('4.00');

    $repeated = reserveStock('checkout-1', $variation, '6.00');
    expect($repeated->first()->id)->toBe($first->first()->id)
        ->and(InventoryReservation::query()->count())->toBe(1);

    expect(fn () => reserveStock('checkout-2', $variation, '5.00'))
        ->toThrow(ValidationException::class);

    expect(InventoryReservation::query()->count())->toBe(1)
        ->and(app(ListInventoryAvailability::class)->forVariation($variation->id)['reserved_quantity'])->toBe('6.00');
});

test('payment-time reservations hold stock without a timeout until a policy is approved', function () {
    $variation = reservationVariation();
    reservationBatch($variation, '10.00');

    $reservation = reserveStock('checkout-no-timeout', $variation, '4.00')->first();

    expect($reservation->status)->toBe(InventoryReservationStatus::Active)
        ->and($reservation->expires_at)->toBeNull()
        ->and(app(ExpireActiveInventoryReservations::class)->handle())->toBe(0)
        ->and(app(ListInventoryAvailability::class)->forVariation($variation->id)['available_quantity'])->toBe('6.00');
});

test('multi-line checkout reservations roll back completely when one line is short', function () {
    $chicken = reservationVariation('Chicken');
    $beef = reservationVariation('Beef');
    reservationBatch($chicken, '10.00');
    reservationBatch($beef, '1.00');

    expect(fn () => app(ReserveInventoryForPayment::class)->handle('checkout-multi', [
        ['product_variation_id' => $chicken->id, 'quantity' => '4.00'],
        ['product_variation_id' => $beef->id, 'quantity' => '2.00'],
    ]))->toThrow(ValidationException::class);

    expect(InventoryReservation::query()->count())->toBe(0)
        ->and(app(ListInventoryAvailability::class)->forVariation($chicken->id)['reserved_quantity'])->toBe('0.00');
});

test('confirming a reservation deducts usable stock with a traceable movement and is idempotent', function () {
    $variation = reservationVariation();
    $batch = reservationBatch($variation, '10.00');
    $actor = User::factory()->staff()->create();

    $reservation = reserveStock('checkout-confirm', $variation, '6.00')->first();

    $confirmed = app(ConfirmInventoryReservation::class)->handle($reservation, $actor, [
        'reference_type' => 'test-order',
        'reference_id' => 77,
    ]);

    expect($confirmed->status)->toBe(InventoryReservationStatus::Confirmed)
        ->and($confirmed->confirmed_at)->not->toBeNull()
        ->and($confirmed->reference_type)->toBe('test-order')
        ->and($confirmed->reference_id)->toBe(77)
        ->and($batch->refresh()->on_hand_quantity)->toBe('4.00');

    $movement = InventoryMovement::query()->where('type', InventoryMovementType::ReservationConfirmed)->firstOrFail();
    expect($movement->quantity)->toBe('6.00')
        ->and($movement->quantity_before)->toBe('10.00')
        ->and($movement->quantity_after)->toBe('4.00')
        ->and($movement->reference_type)->toBe(InventoryReservation::class)
        ->and($movement->reference_id)->toBe($reservation->id)
        ->and($movement->recorded_by)->toBe($actor->id);

    expect(app(ListInventoryAvailability::class)->forVariation($variation->id))->toBe([
        'usable_on_hand' => '4.00',
        'reserved_quantity' => '0.00',
        'available_quantity' => '4.00',
        'in_stock' => true,
    ]);

    app(ConfirmInventoryReservation::class)->handle($confirmed, $actor);
    expect(InventoryMovement::query()->where('type', InventoryMovementType::ReservationConfirmed)->count())->toBe(1);
});

test('confirmation is rejected when usable stock was reduced after reservation', function () {
    $variation = reservationVariation();
    $batch = reservationBatch($variation, '10.00');
    $reservation = reserveStock('checkout-damaged', $variation, '8.00')->first();

    $batch->forceFill(['on_hand_quantity' => '5.00', 'status' => InventoryBatchStatus::Depleted])->save();

    expect(fn () => app(ConfirmInventoryReservation::class)->handle($reservation))
        ->toThrow(ValidationException::class);

    expect($reservation->refresh()->status)->toBe(InventoryReservationStatus::Active)
        ->and($batch->refresh()->on_hand_quantity)->toBe('5.00')
        ->and(InventoryMovement::query()->count())->toBe(0);
});

test('released and expired reservations return to available stock exactly once', function () {
    $variation = reservationVariation();
    reservationBatch($variation, '10.00');

    $released = reserveStock('checkout-release', $variation, '4.00')->first();
    $releaseAction = app(ReleaseInventoryReservation::class);

    $releasedOnce = $releaseAction->handle($released);
    $releasedTwice = $releaseAction->handle($releasedOnce);

    expect($releasedOnce->status)->toBe(InventoryReservationStatus::Released)
        ->and($releasedTwice->released_at->equalTo($releasedOnce->released_at))->toBeTrue()
        ->and(app(ListInventoryAvailability::class)->forVariation($variation->id)['available_quantity'])->toBe('10.00')
        ->and(InventoryMovement::query()->count())->toBe(0);

    $expired = InventoryReservation::factory()->create([
        'inventory_location_id' => InventoryLocation::first()->id,
        'product_variation_id' => $variation->id,
        'checkout_key' => 'checkout-expire',
        'quantity' => '3.00',
        'status' => InventoryReservationStatus::Active,
        'expires_at' => now()->subMinute(),
    ]);
    expect(app(ListInventoryAvailability::class)->forVariation($variation->id)['reserved_quantity'])->toBe('0.00');

    $expireAction = app(ExpireInventoryReservation::class);
    $expiredOnce = $expireAction->handle($expired);
    $expiredTwice = $expireAction->handle($expiredOnce);

    expect($expiredOnce->status)->toBe(InventoryReservationStatus::Expired)
        ->and($expiredTwice->expired_at->equalTo($expiredOnce->expired_at))->toBeTrue()
        ->and(app(ExpireActiveInventoryReservations::class)->handle())->toBe(0)
        ->and(app(ListInventoryAvailability::class)->forVariation($variation->id)['available_quantity'])->toBe('10.00');

    expect(fn () => app(ConfirmInventoryReservation::class)->handle($released))->toThrow(ValidationException::class);
    expect(fn () => app(ReleaseInventoryReservation::class)->handle($expired))->not->toThrow(ValidationException::class);
});

test('expiry sweep transitions due reservations once and validity guards reject invalid transitions', function () {
    $variation = reservationVariation();
    reservationBatch($variation, '10.00');

    $due = InventoryReservation::factory()->create([
        'inventory_location_id' => InventoryLocation::first()->id,
        'product_variation_id' => $variation->id,
        'checkout_key' => 'checkout-due',
        'quantity' => '3.00',
        'status' => InventoryReservationStatus::Active,
        'expires_at' => now()->subSecond(),
    ]);
    $future = reserveStock('checkout-future', $variation, '2.00', now()->addHour())->first();

    expect(fn () => app(ExpireInventoryReservation::class)->handle($future))->toThrow(ValidationException::class);
    expect(app(ExpireActiveInventoryReservations::class)->handle())->toBe(1);
    expect($due->refresh()->status)->toBe(InventoryReservationStatus::Expired)
        ->and($future->refresh()->status)->toBe(InventoryReservationStatus::Active)
        ->and(app(ExpireActiveInventoryReservations::class)->handle())->toBe(0);
});

test('stock arithmetic preserves two-decimal precision', function () {
    $variation = reservationVariation();
    $batch = reservationBatch($variation, '10.00');

    reserveStock('checkout-precision-1', $variation, '3.33');
    reserveStock('checkout-precision-2', $variation, '6.66');

    expect(app(ListInventoryAvailability::class)->forVariation($variation->id))->toBe([
        'usable_on_hand' => '10.00',
        'reserved_quantity' => '9.99',
        'available_quantity' => '0.01',
        'in_stock' => true,
    ]);

    expect(fn () => reserveStock('checkout-precision-3', $variation, '0.02'))->toThrow(ValidationException::class);

    $last = reserveStock('checkout-precision-4', $variation, '0.01')->first();
    expect(app(ListInventoryAvailability::class)->forVariation($variation->id)['available_quantity'])->toBe('0.00');

    app(ConfirmInventoryReservation::class)->handle($last);
    expect($batch->refresh()->on_hand_quantity)->toBe('9.99');
});

test('catalogue and availability APIs expose database-calculated availability', function () {
    $variation = reservationVariation();
    reservationBatch($variation, '10.00');
    reserveStock('checkout-api', $variation, '4.00');

    $this->getJson('/api/v1/products/'.$variation->product->slug)
        ->assertOk()
        ->assertJsonPath('product.variations.0.usable_on_hand', '10.00')
        ->assertJsonPath('product.variations.0.reserved_quantity', '4.00')
        ->assertJsonPath('product.variations.0.available_quantity', '6.00')
        ->assertJsonPath('product.variations.0.in_stock', true);

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonPath('products.0.variations.0.available_quantity', '6.00');

    $this->getJson('/api/v1/inventory/availability?variation_ids[]='.$variation->id)
        ->assertOk()
        ->assertJsonPath('availabilities.0.variation_id', $variation->id)
        ->assertJsonPath('availabilities.0.usable_on_hand', '10.00')
        ->assertJsonPath('availabilities.0.reserved_quantity', '4.00')
        ->assertJsonPath('availabilities.0.available_quantity', '6.00')
        ->assertJsonPath('availabilities.0.in_stock', true);

    $this->getJson('/api/v1/inventory/availability?variation_ids[]=999999')->assertUnprocessable();
});

test('two concurrent reservation attempts cannot reserve more than available stock', function () {
    $workDir = '/tmp/opencode/ff-reservation-'.getmypid();
    @mkdir($workDir, 0777, true);
    $databasePath = $workDir.'/inventory.sqlite';
    touch($databasePath);

    config([
        'database.connections.inv_concurrency' => [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
            'busy_timeout' => 10000,
            'transaction_mode' => 'IMMEDIATE',
        ],
    ]);

    DB::purge('inv_concurrency');
    Artisan::call('migrate', ['--database' => 'inv_concurrency', '--force' => true]);

    $connection = DB::connection('inv_concurrency');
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
    $connection->table('inventory_batches')->insert([
        'inventory_location_id' => $locationId,
        'product_variation_id' => $variationId,
        'batch_code' => 'BATCH-CONCURRENT',
        'supplier_name' => 'Supplier',
        'received_at' => $now,
        'quantity_received' => '10.00',
        'on_hand_quantity' => '10.00',
        'status' => 'active',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $workerPath = $workDir.'/reserve.php';
    $root = base_path();
    file_put_contents($workerPath, <<<PHP
<?php
require '{$root}/vendor/autoload.php';
\$app = require '{$root}/bootstrap/app.php';
\$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
config([
    'database.connections.sqlite.busy_timeout' => 10000,
    'database.connections.sqlite.transaction_mode' => 'IMMEDIATE',
]);
\$job = json_decode(file_get_contents(\$argv[1]), true);
file_put_contents(\$job['ready_file'], 'ready');
while (! file_exists(\$job['go_file'])) {
    usleep(1000);
}
try {
    app(App\\Domains\\Inventory\\Actions\\ReserveInventoryForPayment::class)->handle(
        \$job['checkout_key'],
        [['product_variation_id' => \$job['variation_id'], 'quantity' => \$job['quantity']]],
    );
    file_put_contents(\$job['result_file'], 'reserved');
} catch (Illuminate\\Validation\\ValidationException \$e) {
    file_put_contents(\$job['result_file'], 'rejected');
} catch (Throwable \$e) {
    file_put_contents(\$job['result_file'], 'error:'.get_class(\$e).':'.\$e->getMessage());
}
PHP);

    $goFile = $workDir.'/go';
    $processes = [];
    $pipesByAttempt = [];
    $jobFiles = [];

    foreach (['a', 'b'] as $attempt) {
        $job = [
            'checkout_key' => 'concurrent-'.$attempt,
            'variation_id' => $variationId,
            'quantity' => '6.00',
            'ready_file' => $workDir.'/ready-'.$attempt,
            'go_file' => $goFile,
            'result_file' => $workDir.'/result-'.$attempt,
        ];
        $jobFile = $workDir.'/job-'.$attempt.'.json';
        file_put_contents($jobFile, json_encode($job));
        $jobFiles[$attempt] = $job;

        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $processes[$attempt] = proc_open(
            [PHP_BINARY, $workerPath, $jobFile],
            $descriptors,
            $pipes,
            $root,
            array_merge(getenv(), ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $databasePath, 'APP_ENV' => 'testing']),
        );
        $pipesByAttempt[$attempt] = $pipes;
    }

    $deadline = microtime(true) + 15;
    while (microtime(true) < $deadline) {
        if (file_exists($jobFiles['a']['ready_file']) && file_exists($jobFiles['b']['ready_file'])) {
            break;
        }
        usleep(10000);
    }

    expect(file_exists($jobFiles['a']['ready_file']))->toBeTrue()
        ->and(file_exists($jobFiles['b']['ready_file']))->toBeTrue();

    touch($goFile);

    while (microtime(true) < $deadline) {
        if (file_exists($jobFiles['a']['result_file']) && file_exists($jobFiles['b']['result_file'])) {
            break;
        }
        usleep(10000);
    }

    foreach ($processes as $attempt => $process) {
        foreach ($pipesByAttempt[$attempt] as $pipe) {
            fclose($pipe);
        }
        proc_close($process);
    }

    $results = [
        trim((string) file_get_contents($jobFiles['a']['result_file'])),
        trim((string) file_get_contents($jobFiles['b']['result_file'])),
    ];

    sort($results);
    expect($results)->toBe(['rejected', 'reserved'])
        ->and($connection->table('inventory_reservations')->count())->toBe(1)
        ->and((float) $connection->table('inventory_reservations')->where('status', 'active')->sum('quantity'))->toBe(6.0)
        ->and((float) $connection->table('inventory_batches')->sum('on_hand_quantity'))->toBe(10.0);
});
