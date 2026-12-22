<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Domains\Customer\Actions\UpdateCustomerProfile;
use App\Http\Requests\Customer\UpdateCustomerProfileRequest;
use App\Http\Resources\Customer\CustomerAddressResource;
use App\Http\Resources\Customer\CustomerProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerProfileController
{
    public function show(Request $request): JsonResponse
    {
        $customer = $request->user()->load('addresses');

        return response()->json([
            'profile' => (new CustomerProfileResource($customer))->resolve(),
            'addresses' => CustomerAddressResource::collection($customer->addresses)->resolve(),
        ]);
    }

    public function update(UpdateCustomerProfileRequest $request, UpdateCustomerProfile $updateCustomerProfile): JsonResponse
    {
        $customer = $updateCustomerProfile->handle($request->user(), $request->validated());
        $customer->load('addresses');

        return response()->json([
            'message' => 'Profile updated.',
            'profile' => (new CustomerProfileResource($customer))->resolve(),
        ]);
    }
}
