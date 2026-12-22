<?php

namespace App\Http\Controllers\Customer;

use App\Domains\Customer\Actions\CreateCustomerAddress;
use App\Domains\Customer\Actions\DeleteCustomerAddress;
use App\Domains\Customer\Actions\SetDefaultCustomerAddress;
use App\Domains\Customer\Actions\UpdateCustomerAddress;
use App\Domains\Customer\Models\CustomerAddress;
use App\Http\Requests\Customer\StoreCustomerAddressRequest;
use App\Http\Requests\Customer\UpdateCustomerAddressRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomerAddressController
{
    public function store(StoreCustomerAddressRequest $request, CreateCustomerAddress $createCustomerAddress): RedirectResponse
    {
        $createCustomerAddress->handle($request->user(), $request->validated());

        return redirect()->back()->with('status', 'Address saved.');
    }

    public function update(
        UpdateCustomerAddressRequest $request,
        CustomerAddress $address,
        UpdateCustomerAddress $updateCustomerAddress,
    ): RedirectResponse {
        $ownedAddress = $request->user()->addresses()->whereKey($address)->firstOrFail();
        $updateCustomerAddress->handle($request->user(), $ownedAddress, $request->validated());

        return redirect()->back()->with('status', 'Address updated.');
    }

    public function destroy(
        Request $request,
        CustomerAddress $address,
        DeleteCustomerAddress $deleteCustomerAddress,
    ): RedirectResponse {
        $ownedAddress = $request->user()->addresses()->whereKey($address)->firstOrFail();
        $deleteCustomerAddress->handle($request->user(), $ownedAddress);

        return redirect()->back()->with('status', 'Address deleted.');
    }

    public function setDefault(
        Request $request,
        CustomerAddress $address,
        SetDefaultCustomerAddress $setDefaultCustomerAddress,
    ): RedirectResponse {
        $ownedAddress = $request->user()->addresses()->whereKey($address)->firstOrFail();
        $setDefaultCustomerAddress->handle($request->user(), $ownedAddress);

        return redirect()->back()->with('status', 'Default address updated.');
    }
}
