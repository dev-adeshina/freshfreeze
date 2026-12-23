<?php

namespace App\Http\Controllers\Customer;

use App\Domains\Cart\Queries\GetCartSummary;
use App\Domains\Delivery\Queries\ListDeliveryZones;
use App\Domains\Order\Enums\PaymentMethodChoice;
use App\Domains\Pricing\Support\KoboMoney;
use App\Http\Resources\Customer\CustomerAddressResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController
{
    public function show(Request $request, ListDeliveryZones $listDeliveryZones, GetCartSummary $getCartSummary): Response
    {
        $customer = $request->user();
        $isCustomer = $customer !== null && $customer->isCustomer() && $customer->is_active;

        $zones = $listDeliveryZones->handle(activeOnly: true)->map(fn ($zone): array => [
            'id' => $zone->id,
            'name' => $zone->name,
            'fee_kobo' => (int) $zone->fee_kobo,
            'fee_formatted' => KoboMoney::format((int) $zone->fee_kobo),
            'delivery_windows' => array_values($zone->delivery_windows ?? []),
        ])->values();

        $addresses = $isCustomer
            ? CustomerAddressResource::collection(
                $customer->addresses()->latest('is_default')->latest('id')->get(),
            )->resolve()
            : [];

        return Inertia::render('customer/Checkout', [
            'deliveryZones' => $zones,
            'cart' => $isCustomer ? $getCartSummary->handle($customer) : null,
            'addresses' => $addresses,
            'customer' => $isCustomer ? [
                'name' => $customer->name,
                'phone' => $customer->phone,
                'email' => $customer->email,
            ] : null,
            'paymentMethods' => PaymentMethodChoice::options(),
        ]);
    }
}
