<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Customer\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteCustomerAddress
{
    public function handle(User $customer, CustomerAddress $address): void
    {
        $address->assertOwnedBy($customer);

        DB::transaction(function () use ($customer, $address): void {
            $lockedAddress = $customer->addresses()->lockForUpdate()->findOrFail($address->id);
            $wasDefault = $lockedAddress->is_default;

            $lockedAddress->delete();

            if ($wasDefault) {
                $replacement = $customer->addresses()
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->first();

                if ($replacement !== null) {
                    $replacement->forceFill(['is_default' => true])->save();
                }
            }
        });
    }
}
