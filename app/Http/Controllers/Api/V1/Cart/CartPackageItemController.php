<?php

namespace App\Http\Controllers\Api\V1\Cart;

use App\Domains\Cart\Queries\GetCartSummary;
use App\Domains\Promotion\Actions\AddPackageToCart;
use App\Domains\Promotion\Actions\RemoveCartPackageItem;
use App\Domains\Promotion\Actions\UpdateCartPackageItem;
use App\Domains\Promotion\Models\CartPackageItem;
use App\Http\Requests\Promotion\StoreCartPackageItemRequest;
use App\Http\Requests\Promotion\UpdateCartPackageItemRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartPackageItemController
{
    public function store(
        StoreCartPackageItemRequest $request,
        AddPackageToCart $addPackageToCart,
        GetCartSummary $getCartSummary,
    ): JsonResponse {
        $validated = $request->validated();
        $addPackageToCart->handle($request->user(), (int) $validated['package_id'], (int) $validated['package_quantity']);

        return response()->json([
            'message' => 'Package added to cart.',
            'cart' => $getCartSummary->handle($request->user()),
        ], 201);
    }

    public function update(
        UpdateCartPackageItemRequest $request,
        CartPackageItem $cartPackageItem,
        UpdateCartPackageItem $updateCartPackageItem,
        GetCartSummary $getCartSummary,
    ): JsonResponse {
        $this->ensureOwned($request, $cartPackageItem);
        $updateCartPackageItem->handle($request->user(), $cartPackageItem, (int) $request->validated('package_quantity'));

        return response()->json([
            'message' => 'Cart package updated.',
            'cart' => $getCartSummary->handle($request->user()),
        ]);
    }

    public function destroy(
        Request $request,
        CartPackageItem $cartPackageItem,
        RemoveCartPackageItem $removeCartPackageItem,
        GetCartSummary $getCartSummary,
    ): JsonResponse {
        $this->ensureOwned($request, $cartPackageItem);
        $removeCartPackageItem->handle($request->user(), $cartPackageItem);

        return response()->json([
            'message' => 'Cart package removed.',
            'cart' => $getCartSummary->handle($request->user()),
        ]);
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
