<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Customer\Models\CustomerAddress;
use App\Domains\Customer\Support\AddressAttributes;
use App\Domains\Customer\Support\AddressValidation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateCustomerAddress
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $customer, array $attributes): CustomerAddress
    {
        Validator::make($attributes, AddressValidation::rules())->validate();

        $data = AddressAttributes::normalize($attributes);
        $requestedDefault = filter_var($attributes['is_default'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return DB::transaction(function () use ($customer, $data, $requestedDefault): CustomerAddress {
            $existingCount = $customer->addresses()->lockForUpdate()->count();
            $makeDefault = $requestedDefault || $existingCount === 0;

            if ($makeDefault) {
                $customer->addresses()->where('is_default', true)->update(['is_default' => false]);
            }

            return $customer->addresses()->create([
                ...$data,
                'is_default' => $makeDefault,
            ]);
        });
    }
}
