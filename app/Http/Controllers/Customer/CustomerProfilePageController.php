<?php

namespace App\Http\Controllers\Customer;

use App\Domains\Customer\Support\DeliveryZones;
use App\Http\Resources\Customer\CustomerAddressResource;
use App\Http\Resources\Customer\CustomerProfileResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerProfilePageController
{
    public function show(Request $request): Response
    {
        $customer = $request->user();
        $profile = null;
        $addresses = [];

        if ($customer !== null && $customer->isCustomer() && $customer->is_active) {
            $customer->load('addresses');
            $profile = (new CustomerProfileResource($customer))->resolve();
            $addresses = CustomerAddressResource::collection($customer->addresses)->resolve();
        }

        return Inertia::render('customer/Profile', [
            'profile' => $profile,
            'addresses' => $addresses,
            'deliveryZones' => DeliveryZones::all(),
        ]);
    }
}
