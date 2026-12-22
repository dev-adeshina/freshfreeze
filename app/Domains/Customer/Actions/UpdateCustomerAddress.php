<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Customer\Models\CustomerAddress;
use App\Domains\Customer\Support\AddressAttributes;
use App\Domains\Customer\Support\AddressValidation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UpdateCustomerAddress
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $customer, CustomerAddress $address, array $attributes): CustomerAddress
    {
        $address->assertOwnedBy($customer);
        Validator::make($attributes, AddressValidation::rules())->validate();

        $data = AddressAttributes::normalize($attributes);
        $requestedDefault = filter_var($attributes['is_default'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return DB::transaction(function () use ($customer, $address, $data, $requestedDefault): CustomerAddress {
            $lockedAddress = $customer->addresses()->lockForUpdate()->findOrFail($address->id);

            if ($lockedAddress->is_default && ! $requestedDefault) {
                throw ValidationException::withMessages([
                    'is_default' => 'Assign another address as default before removing default from this address.',
                ]);
            }

            if ($requestedDefault) {
                $customer->addresses()
                    ->whereKeyNot($lockedAddress->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $lockedAddress->forceFill([
                ...$data,
                'is_default' => $lockedAddress->is_default || $requestedDefault,
            ])->save();

            return $lockedAddress->refresh();
        });
    }
}
