<?php

namespace App\Domains\Identity\Actions;

use App\Enums\AccountType;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class ResolveDevelopmentAdmin
{
    /**
     * Resolve the local-only default admin account for development sign-in.
     *
     * The account is provisioned on first use with a hashed password and never
     * elevates an existing customer or inactive account. Outside APP_ENV=local,
     * no development admin exists.
     */
    public function handle(string $email, string $password): ?User
    {
        if (! app()->environment('local')) {
            return null;
        }

        $devEmail = config('auth.dev_admin.email');
        $devPassword = config('auth.dev_admin.password');

        if (! is_string($devEmail) || $devEmail === '' || ! is_string($devPassword) || $devPassword === '') {
            return null;
        }

        if ($email !== strtolower($devEmail) || $password !== $devPassword) {
            return null;
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Development Admin',
                'account_type' => AccountType::Staff,
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => $devPassword,
            ],
        );

        if (! $user->isStaff() || ! $user->is_active || ! Hash::check($devPassword, (string) $user->password)) {
            return null;
        }

        $this->grantDevelopmentPermissions($user);

        return $user;
    }

    /**
     * Give the local-only admin the catalogue, pricing, inventory and pre-order permissions needed to exercise admin flows.
     */
    private function grantDevelopmentPermissions(User $user): void
    {
        $permissions = [
            Permission::query()->firstOrCreate(
                ['slug' => 'catalog.manage'],
                ['name' => 'Manage catalogue'],
            ),
            Permission::query()->firstOrCreate(
                ['slug' => 'pricing.manage'],
                ['name' => 'Manage pricing'],
            ),
            Permission::query()->firstOrCreate(
                ['slug' => 'inventory.manage'],
                ['name' => 'Manage inventory'],
            ),
            Permission::query()->firstOrCreate(
                ['slug' => 'orders.release-preorder'],
                ['name' => 'Release pre-orders'],
            ),
            Permission::query()->firstOrCreate(
                ['slug' => 'orders.manage'],
                ['name' => 'Manage orders'],
            ),
            Permission::query()->firstOrCreate(
                ['slug' => 'delivery.manage'],
                ['name' => 'Manage delivery zones'],
            ),
            Permission::query()->firstOrCreate(
                ['slug' => 'payments.verify'],
                ['name' => 'Verify payments'],
            ),
            Permission::query()->firstOrCreate(
                ['slug' => 'payments.manage-gateways'],
                ['name' => 'Manage payment gateways'],
            ),
            Permission::query()->firstOrCreate(
                ['slug' => 'promotions.manage'],
                ['name' => 'Manage promotional packages and quotations'],
            ),
        ];

        $role = Role::query()->firstOrCreate(
            ['slug' => 'development-administrator'],
            ['name' => 'Development Administrator'],
        );

        $role->permissions()->syncWithoutDetaching(array_map(fn (Permission $permission): int => $permission->getKey(), $permissions));
        $user->roles()->syncWithoutDetaching([$role->getKey()]);
    }
}
