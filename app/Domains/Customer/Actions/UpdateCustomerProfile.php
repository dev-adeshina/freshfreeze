<?php

namespace App\Domains\Customer\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UpdateCustomerProfile
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $customer, array $attributes): User
    {
        $name = is_string($attributes['name'] ?? null) ? trim($attributes['name']) : null;
        $email = is_string($attributes['email'] ?? null) ? strtolower(trim($attributes['email'])) : null;
        $normalizedEmail = $email === '' ? null : $email;

        Validator::make([
            'name' => $name,
            'email' => $normalizedEmail,
        ], [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($customer->id)],
        ])->validate();
        $changes = ['name' => $name];

        if ($normalizedEmail !== $customer->email) {
            $changes['email'] = $normalizedEmail;
            $changes['email_verified_at'] = null;
        }

        $customer->forceFill($changes)->save();

        return $customer->refresh();
    }
}
