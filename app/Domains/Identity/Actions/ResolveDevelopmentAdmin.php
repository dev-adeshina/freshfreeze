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

        $this->grantDevelopmentCatalogPermission($user);

        return $user;
    }

    /**
     * Give the local-only admin the catalog permission needed to exercise Unit 008 flows.
     */
    private function grantDevelopmentCatalogPermission(User $user): void
    {
        $permission = Permission::query()->firstOrCreate(
            ['slug' => 'catalog.manage'],
            ['name' => 'Manage catalogue'],
        );

        $role = Role::query()->firstOrCreate(
            ['slug' => 'development-administrator'],
            ['name' => 'Development Administrator'],
        );

        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);
    }
}
