<?php

namespace App\Http\Controllers\Api\V1\Cart;

use App\Domains\Cart\Actions\AddCartItem;
use App\Domains\Cart\Actions\RemoveCartItem;
use App\Domains\Cart\Actions\UpdateCartItem;
use App\Domains\Cart\Models\CartItem;
use App\Domains\Cart\Queries\GetCartRecommendations;
use App\Domains\Cart\Queries\GetCartSummary;
use App\Http\Requests\Cart\StoreCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Http\Resources\Catalog\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController
{
    public function show(Request $request, GetCartSummary $getCartSummary): JsonResponse
    {
        $summary = $getCartSummary->handle($request->user());

        return response()->json([
            'cart' => $summary,
        ]);
    }

    public function recommendations(Request $request, GetCartRecommendations $getCartRecommendations): JsonResponse
    {
        try {
            $recommended = $getCartRecommendations->handle($request->user());
        } catch (\Throwable $e) {
            // Recommendation retrieval must never block the cart.
            $recommended = [];
        }

        return response()->json([
            'recommendations' => ProductResource::collection($recommended)->resolve(),
        ]);
    }

    public function store(StoreCartItemRequest $request, AddCartItem $addCartItem, GetCartSummary $getCartSummary): JsonResponse
    {
        $validated = $request->validated();
        $addCartItem->handle($request->user(), (int) $validated['product_variation_id'], $validated['quantity']);

        return response()->json([
            'message' => 'Item added to cart.',
            'cart' => $getCartSummary->handle($request->user()),
        ], 201);
    }

    public function update(
        UpdateCartItemRequest $request,
        CartItem $cartItem,
        UpdateCartItem $updateCartItem,
        GetCartSummary $getCartSummary,
    ): JsonResponse {
        $this->ensureOwned($request, $cartItem);

        $updateCartItem->handle($request->user(), $cartItem, $request->validated('quantity'));

        return response()->json([
            'message' => 'Cart item updated.',
            'cart' => $getCartSummary->handle($request->user()),
        ]);
    }

    public function destroy(Request $request, CartItem $cartItem, RemoveCartItem $removeCartItem, GetCartSummary $getCartSummary): JsonResponse
    {
        $this->ensureOwned($request, $cartItem);
        $removeCartItem->handle($request->user(), $cartItem);

        return response()->json([
            'message' => 'Cart item removed.',
            'cart' => $getCartSummary->handle($request->user()),
        ]);
    }

    public function validateCart(Request $request, GetCartSummary $getCartSummary): JsonResponse
    {
        $summary = $getCartSummary->handle($request->user());

        return response()->json([
            'message' => $summary['can_checkout'] ? 'Cart is ready for checkout.' : 'Cart has issues that must be resolved before checkout.',
            'cart' => $summary,
        ], $summary['can_checkout'] ? 200 : 422);
    }

    private function ensureOwned(Request $request, CartItem $cartItem): void
    {
        $cartItem->loadMissing('cart');

        if ($cartItem->cart === null || $cartItem->cart->user_id !== $request->user()->id) {
            throw ValidationException::withMessages([
                'cart_item' => 'Cart item not found.',
            ])->status(404);
        }
    }
}
