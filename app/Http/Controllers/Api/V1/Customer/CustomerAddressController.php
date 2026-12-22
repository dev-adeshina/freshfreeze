<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Domains\Customer\Actions\CreateCustomerAddress;
use App\Domains\Customer\Actions\DeleteCustomerAddress;
use App\Domains\Customer\Actions\SetDefaultCustomerAddress;
use App\Domains\Customer\Actions\UpdateCustomerAddress;
use App\Domains\Customer\Models\CustomerAddress;
use App\Http\Requests\Customer\StoreCustomerAddressRequest;
use App\Http\Requests\Customer\UpdateCustomerAddressRequest;
use App\Http\Resources\Customer\CustomerAddressResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerAddressController
{
    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()->addresses()->latest('is_default')->latest('id')->get();

        return response()->json([
            'addresses' => CustomerAddressResource::collection($addresses)->resolve(),
        ]);
    }

    public function store(StoreCustomerAddressRequest $request, CreateCustomerAddress $createCustomerAddress): JsonResponse
    {
        $address = $createCustomerAddress->handle($request->user(), $request->validated());

        return response()->json([
            'message' => 'Address created.',
            'address' => (new CustomerAddressResource($address))->resolve(),
        ], 201);
    }

    public function show(Request $request, CustomerAddress $address): JsonResponse
    {
        $ownedAddress = $request->user()->addresses()->whereKey($address)->firstOrFail();

        return response()->json([
            'address' => (new CustomerAddressResource($ownedAddress))->resolve(),
        ]);
    }

    public function update(
        UpdateCustomerAddressRequest $request,
        CustomerAddress $address,
        UpdateCustomerAddress $updateCustomerAddress,
    ): JsonResponse {
        $ownedAddress = $request->user()->addresses()->whereKey($address)->firstOrFail();
        $updated = $updateCustomerAddress->handle($request->user(), $ownedAddress, $request->validated());

        return response()->json([
            'message' => 'Address updated.',
            'address' => (new CustomerAddressResource($updated))->resolve(),
        ]);
    }

    public function destroy(
        Request $request,
        CustomerAddress $address,
        DeleteCustomerAddress $deleteCustomerAddress,
    ): JsonResponse {
        $ownedAddress = $request->user()->addresses()->whereKey($address)->firstOrFail();
        $deleteCustomerAddress->handle($request->user(), $ownedAddress);

        return response()->json([
            'message' => 'Address deleted.',
        ]);
    }

    public function setDefault(
        Request $request,
        CustomerAddress $address,
        SetDefaultCustomerAddress $setDefaultCustomerAddress,
    ): JsonResponse {
        $ownedAddress = $request->user()->addresses()->whereKey($address)->firstOrFail();
        $defaultAddress = $setDefaultCustomerAddress->handle($request->user(), $ownedAddress);

        return response()->json([
            'message' => 'Default address updated.',
            'address' => (new CustomerAddressResource($defaultAddress))->resolve(),
        ]);
    }
}
