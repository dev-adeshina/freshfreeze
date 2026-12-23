<?php

namespace App\Domains\Cart\Actions;

use App\Domains\Cart\Models\CartItem;
use App\Domains\Catalog\Models\ProductVariation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddCartItem
{
    public function __construct(
        private readonly ResolveCartForCustomer $resolveCartForCustomer,
        private readonly ValidateCartLine $validateCartLine,
    ) {}

    public function handle(User $customer, int $variationId, mixed $quantity): CartItem
    {
        $variation = ProductVariation::query()->find($variationId);

        if ($variation === null) {
            throw ValidationException::withMessages([
                'product_variation_id' => 'The selected product variation could not be found.',
            ]);
        }

        return DB::transaction(function () use ($customer, $variation, $quantity): CartItem {
            $cart = $this->resolveCartForCustomer->handle($customer);

            $existing = $cart->items()
                ->where('product_variation_id', $variation->id)
                ->lockForUpdate()
                ->first();

            $requested = $existing !== null
                ? bcadd((string) $existing->quantity, (string) $quantity, 2)
                : (string) $quantity;

            $validated = $this->validateCartLine->handle($variation, $requested);

            if ($existing !== null) {
                $existing->forceFill(['quantity' => $validated['quantity']])->save();

                return $existing->refresh();
            }

            return $cart->items()->create([
                'product_variation_id' => $variation->id,
                'quantity' => $validated['quantity'],
            ]);
        });
    }
}
