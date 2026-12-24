<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, int $id): bool {
    return $user->id === $id;
}, ['guards' => ['web']]);

Broadcast::channel('customers.{customerId}.orders', function (User $user, int $customerId): bool {
    return $user->isCustomer() && $user->is_active && $user->id === $customerId;
}, ['guards' => ['web']]);

Broadcast::channel('staff.operations', function (User $user): bool {
    return $user->isStaff() && $user->is_active;
}, ['guards' => ['staff']]);

Broadcast::channel('staff.{staffId}.notifications', function (User $user, int $staffId): bool {
    return $user->isStaff() && $user->is_active && $user->id === $staffId;
}, ['guards' => ['staff']]);
