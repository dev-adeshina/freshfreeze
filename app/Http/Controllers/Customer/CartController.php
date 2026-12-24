<?php

namespace App\Http\Controllers\Customer;

use App\Domains\Cart\Actions\AddCartItem;
use App\Domains\Cart\Actions\RemoveCartItem;
use App\Domains\Cart\Actions\UpdateCartItem;
use App\Domains\Cart\Models\CartItem;
use App\Domains\Cart\Queries\GetCartRecommendations;
use App\Domains\Cart\Queries\GetCartSummary;
use App\Http\Requests\Cart\StoreCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Http\Resources\Catalog\ProductResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Throwable;

class CartController
{
    public function show(Request $request, GetCartSummary $getCartSummary, GetCartRecommendations $getCartRecommendations): InertiaResponse
    {
        $customer = $request->user();

        $recommendations = [];
        if ($customer && $customer->isCustomer() && $customer->is_active) {
            try {
                $recommendations = ProductResource::collection($getCartRecommendations->handle($customer))->resolve();
            } catch (Throwable) {
                // Recommendations are non-critical; keep cart and checkout usable.
                $recommendations = [];
            }
        }

        return Inertia::render('customer/Cart', [
            'cart' => $customer && $customer->isCustomer() && $customer->is_active
                ? $getCartSummary->handle($customer)
                : null,
            'canManageCart' => (bool) ($customer && $customer->isCustomer() && $customer->is_active),
            'recommendations' => $recommendations,
        ]);
    }

    public function store(StoreCartItemRequest $request, AddCartItem $addCartItem): RedirectResponse
    {
        $validated = $request->validated();
        $addCartItem->handle($request->user(), (int) $validated['product_variation_id'], $validated['quantity']);

        return redirect()->back()->with('status', 'Item added to cart.');
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem, UpdateCartItem $updateCartItem): RedirectResponse
    {
        $this->ensureOwned($request, $cartItem);
        $updateCartItem->handle($request->user(), $cartItem, $request->validated('quantity'));

        return redirect()->back()->with('status', 'Cart updated.');
    }

    public function destroy(Request $request, CartItem $cartItem, RemoveCartItem $removeCartItem): RedirectResponse
    {
        $this->ensureOwned($request, $cartItem);
        $removeCartItem->handle($request->user(), $cartItem);

        return redirect()->back()->with('status', 'Item removed from cart.');
    }

    public function validateCart(Request $request, GetCartSummary $getCartSummary): RedirectResponse
    {
        $summary = $getCartSummary->handle($request->user());

        if (! $summary['can_checkout']) {
            return redirect()->route('cart')->withErrors([
                'cart' => 'Some cart items need attention before checkout.',
            ]);
        }

        return redirect()->route('checkout');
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
