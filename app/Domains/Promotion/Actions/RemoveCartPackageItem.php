<?php

namespace App\Domains\Promotion\Actions;

use App\Domains\Promotion\Models\CartPackageItem;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class RemoveCartPackageItem
{
    public function handle(User $customer, CartPackageItem $item): void
    {
        $owned = CartPackageItem::query()
            ->whereKey($item->id)
            ->whereHas('cart', fn ($query) => $query->where('user_id', $customer->id))
            ->first();

        if ($owned === null) {
            throw ValidationException::withMessages(['cart_item' => 'Cart package not found.'])->status(404);
        }

        $owned->delete();
    }
}
