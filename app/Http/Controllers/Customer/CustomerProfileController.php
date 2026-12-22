<?php

namespace App\Http\Controllers\Customer;

use App\Domains\Customer\Actions\UpdateCustomerProfile;
use App\Http\Requests\Customer\UpdateCustomerProfileRequest;
use Illuminate\Http\RedirectResponse;

class CustomerProfileController
{
    public function update(UpdateCustomerProfileRequest $request, UpdateCustomerProfile $updateCustomerProfile): RedirectResponse
    {
        $updateCustomerProfile->handle($request->user(), $request->validated());

        return redirect()->back()->with('status', 'Profile updated.');
    }
}
