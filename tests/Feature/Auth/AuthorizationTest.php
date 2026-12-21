<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['auth:staff', 'account.type:staff', 'permission:manage-orders'])
        ->get('/admin/_test/protected', fn () => response()->json(['ok' => true]));
});

test('staff member with multiple roles receives union of permissions', function () {
    $user = User::factory()->staff()->create();
    $manageOrders = Permission::query()->create(['name' => 'Manage orders', 'slug' => 'manage-orders']);
    $viewReports = Permission::query()->create(['name' => 'View reports', 'slug' => 'view-reports']);

    $roleA = Role::query()->create(['name' => 'Operations', 'slug' => 'operations']);
    $roleB = Role::query()->create(['name' => 'Finance', 'slug' => 'finance']);

    $roleA->permissions()->attach($manageOrders);
    $roleB->permissions()->attach($viewReports);
    $user->roles()->attach([$roleA->id, $roleB->id]);

    expect($user->hasPermission('manage-orders'))->toBeTrue();
    expect($user->hasPermission('view-reports'))->toBeTrue();

    $this->actingAs($user, 'staff')
        ->get('/admin/_test/protected')
        ->assertOk()
        ->assertJson(['ok' => true]);
});

test('staff without required permission gets 403', function () {
    $user = User::factory()->staff()->create();
    $role = Role::query()->create(['name' => 'Support', 'slug' => 'support']);
    $permission = Permission::query()->create(['name' => 'View customers', 'slug' => 'view-customers']);
    $role->permissions()->attach($permission);
    $user->roles()->attach($role);

    $this->actingAs($user, 'staff')
        ->get('/admin/_test/protected')
        ->assertForbidden();
});

test('real staff role-assignment action is protected by permission', function () {
    $actor = User::factory()->staff()->create();
    $target = User::factory()->staff()->create();
    $role = Role::query()->create(['name' => 'Operations', 'slug' => 'operations']);

    $this->actingAs($actor, 'staff')
        ->put(route('admin.staff.roles.update', $target), ['roles' => [$role->id]])
        ->assertForbidden();

    $permission = Permission::query()->create(['name' => 'Manage staff', 'slug' => 'manage-staff']);
    $role->permissions()->attach($permission);
    $actor->roles()->attach($role);
    $actor->refresh();

    $this->actingAs($actor, 'staff')
        ->put(route('admin.staff.roles.update', $target), ['roles' => [$role->id]])
        ->assertRedirect();

    expect($target->fresh()->roles->pluck('id')->all())->toBe([$role->id]);
    $this->assertDatabaseHas('authentication_audits', [
        'event' => 'staff.roles.updated',
        'user_id' => $actor->id,
        'identifier' => $target->email,
    ]);
});

test('customer api token without customer ability is rejected', function () {
    $customer = User::factory()->customer()->create();
    $token = $customer->createToken('restricted-device', [])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/auth/customer/me')
        ->assertForbidden();
});

test('inactive staff account cannot authenticate or access admin', function () {
    $staff = User::factory()->staff()->inactive()->create([
        'email' => 'inactive@example.com',
    ]);

    $this->post('/admin/login', [
        'email' => 'inactive@example.com',
        'password' => 'password',
    ])->assertSessionHasErrors(['email']);

    $this->actingAs($staff, 'staff')
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('unauthenticated and wrong-context api requests receive 401 or 403', function () {
    Route::middleware(['auth:sanctum', 'account.type:customer'])
        ->get('/api/v1/_test/customer-only', fn () => response()->json(['ok' => true]));

    $this->getJson('/api/v1/_test/customer-only')
        ->assertStatus(401)
        ->assertJson(['message' => 'Unauthenticated.', 'errors' => []]);

    $staff = User::factory()->staff()->create();
    $token = $staff->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/_test/customer-only')
        ->assertStatus(403)
        ->assertJson(['message' => 'This action is unauthorized.', 'errors' => []]);
});
