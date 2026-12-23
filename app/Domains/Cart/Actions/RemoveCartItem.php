<?php

namespace App\Domains\Cart\Actions;

use App\Domains\Cart\Models\CartItem;
use App\Models\User;

class RemoveCartItem
{
    public function handle(User $customer, CartItem $item): void
    {
        CartItem::query()
            ->whereKey($item->id)
            ->whereHas('cart', fn ($query) => $query->where('user_id', $customer->id))
            ->delete();
    }
}
