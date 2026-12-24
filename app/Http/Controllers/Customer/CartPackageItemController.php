<?php

namespace App\Http\Controllers\Customer;

use App\Domains\Promotion\Actions\AddPackageToCart;
use App\Domains\Promotion\Actions\RemoveCartPackageItem;
use App\Domains\Promotion\Actions\UpdateCartPackageItem;
use App\Domains\Promotion\Models\CartPackageItem;
use App\Http\Requests\Promotion\StoreCartPackageItemRequest;
use App\Http\Requests\Promotion\UpdateCartPackageItemRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartPackageItemController
{
    public function store(
        StoreCartPackageItemRequest $request,
        AddPackageToCart $addPackageToCart,
    ): RedirectResponse {
        $validated = $request->validated();
        $addPackageToCart->handle($request->user(), (int) $validated['package_id'], (int) $validated['package_quantity']);

        return redirect()->back()->with('status', 'Package added to cart.');
    }

    public function update(
        UpdateCartPackageItemRequest $request,
        CartPackageItem $cartPackageItem,
        UpdateCartPackageItem $updateCartPackageItem,
    ): RedirectResponse {
        $this->ensureOwned($request, $cartPackageItem);
        $updateCartPackageItem->handle($request->user(), $cartPackageItem, (int) $request->validated('package_quantity'));

        return redirect()->back()->with('status', 'Package updated.');
    }

    public function destroy(
        Request $request,
        CartPackageItem $cartPackageItem,
        RemoveCartPackageItem $removeCartPackageItem,
    ): RedirectResponse {
        $this->ensureOwned($request, $cartPackageItem);
        $removeCartPackageItem->handle($request->user(), $cartPackageItem);

        return redirect()->back()->with('status', 'Package removed from cart.');
    }

    private function ensureOwned(Request $request, CartPackageItem $cartPackageItem): void
    {
        $cartPackageItem->loadMissing('cart');

        if ($cartPackageItem->cart === null || $cartPackageItem->cart->user_id !== $request->user()->id) {
            throw ValidationException::withMessages([
                'cart_item' => 'Cart package not found.',
            ])->status(404);
        }
    }
}
