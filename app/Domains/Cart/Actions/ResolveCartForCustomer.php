<?php

namespace App\Domains\Cart\Actions;

use App\Domains\Cart\Models\Cart;
use App\Models\User;

class ResolveCartForCustomer
{
    public function handle(User $customer): Cart
    {
        return Cart::query()->firstOrCreate([
            'user_id' => $customer->id,
        ]);
    }
}
