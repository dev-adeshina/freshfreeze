<?php

namespace App\Domains\Promotion\Actions;

use App\Domains\Cart\Models\Cart;
use App\Domains\Promotion\Models\CartPackageItem;
use App\Domains\Promotion\Queries\QuoteCartPackages;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateCartPackageItem
{
    public function __construct(private readonly QuoteCartPackages $quoteCartPackages) {}

    public function handle(User $customer, CartPackageItem $item, int $packageQuantity): CartPackageItem
    {
        if (! $customer->isCustomer() || ! $customer->is_active) {
            throw ValidationException::withMessages(['customer' => 'Sign in as an active customer to update packages.']);
        }

        if ($packageQuantity < 1) {
            throw ValidationException::withMessages(['package_quantity' => 'Package quantity must be at least 1.']);
        }

        return DB::transaction(function () use ($customer, $item, $packageQuantity): CartPackageItem {
            $owned = CartPackageItem::query()
                ->whereKey($item->id)
                ->whereHas('cart', fn ($query) => $query->where('user_id', $customer->id))
                ->lockForUpdate()
                ->first();

            if ($owned === null) {
                throw ValidationException::withMessages(['cart_item' => 'Cart package not found.'])->status(404);
            }

            $cart = Cart::query()->whereKey($owned->cart_id)->lockForUpdate()->firstOrFail();
            $owned->loadMissing('package');

            $quoted = $this->quoteCartPackages->handle(
                $cart,
                lockAvailability: true,
                additionalPackage: $owned->package,
                additionalQuantity: $packageQuantity,
                excludeCartPackageItemId: $owned->id,
            );

            if (! $quoted['can_checkout']) {
                throw ValidationException::withMessages([
                    'package' => $quoted['issues'][0] ?? 'This package cannot be updated right now.',
                ]);
            }

            $owned->forceFill(['package_quantity' => $packageQuantity])->save();

            return $owned->refresh();
        });
    }
}
