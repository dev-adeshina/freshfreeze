<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Customer\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SetDefaultCustomerAddress
{
    public function handle(User $customer, CustomerAddress $address): CustomerAddress
    {
        $address->assertOwnedBy($customer);

        return DB::transaction(function () use ($customer, $address): CustomerAddress {
            $lockedAddress = $customer->addresses()->lockForUpdate()->findOrFail($address->id);

            $customer->addresses()
                ->whereKeyNot($lockedAddress->id)
                ->where('is_default', true)
                ->update(['is_default' => false]);

            if (! $lockedAddress->is_default) {
                $lockedAddress->forceFill(['is_default' => true])->save();
            }

            return $lockedAddress->refresh();
        });
    }
}
