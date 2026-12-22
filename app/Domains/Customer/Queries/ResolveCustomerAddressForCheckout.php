<?php

namespace App\Domains\Customer\Queries;

use App\Domains\Customer\Exceptions\AddressNotOwnedException;
use App\Domains\Customer\Models\CustomerAddress;
use App\Models\User;

class ResolveCustomerAddressForCheckout
{
    /**
     * Resolve a customer's own address for checkout without trusting client ownership claims.
     * When no identifier is supplied, the customer's default address is returned.
     */
    public function handle(User $customer, ?int $addressId = null): ?CustomerAddress
    {
        if ($addressId !== null) {
            $address = $customer->addresses()->find($addressId);

            if ($address === null) {
                throw AddressNotOwnedException::forCustomer($addressId);
            }

            return $address;
        }

        return $customer->addresses()->where('is_default', true)->first();
    }
}
