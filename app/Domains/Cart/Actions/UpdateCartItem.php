<?php

namespace App\Domains\Cart\Actions;

use App\Domains\Cart\Models\CartItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateCartItem
{
    public function __construct(private readonly ValidateCartLine $validateCartLine) {}

    public function handle(User $customer, CartItem $item, mixed $quantity): CartItem
    {
        return DB::transaction(function () use ($customer, $item, $quantity): CartItem {
            $owned = CartItem::query()
                ->whereKey($item->id)
                ->whereHas('cart', fn ($query) => $query->where('user_id', $customer->id))
                ->lockForUpdate()
                ->first();

            if ($owned === null) {
                throw ValidationException::withMessages([
                    'cart_item' => 'Cart item not found.',
                ])->status(404);
            }

            $owned->load('variation');
            $validated = $this->validateCartLine->handle($owned->variation, $quantity);

            $owned->forceFill(['quantity' => $validated['quantity']])->save();

            return $owned->refresh();
        });
    }
}
