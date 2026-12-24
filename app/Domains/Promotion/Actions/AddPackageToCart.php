<?php

namespace App\Domains\Promotion\Actions;

use App\Domains\Cart\Actions\ResolveCartForCustomer;
use App\Domains\Cart\Models\Cart;
use App\Domains\Promotion\Models\CartPackageItem;
use App\Domains\Promotion\Models\PromotionalPackage;
use App\Domains\Promotion\Queries\QuoteCartPackages;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddPackageToCart
{
    public function __construct(
        private readonly ResolveCartForCustomer $resolveCartForCustomer,
        private readonly QuoteCartPackages $quoteCartPackages,
    ) {}

    public function handle(User $customer, int $packageId, int $packageQuantity): CartPackageItem
    {
        if (! $customer->isCustomer() || ! $customer->is_active) {
            throw ValidationException::withMessages(['customer' => 'Sign in as an active customer to add packages.']);
        }

        if ($packageQuantity < 1) {
            throw ValidationException::withMessages(['package_quantity' => 'Package quantity must be at least 1.']);
        }

        $package = PromotionalPackage::query()->find($packageId);

        if ($package === null) {
            throw ValidationException::withMessages(['package_id' => 'The selected package could not be found.']);
        }

        return DB::transaction(function () use ($customer, $package, $packageQuantity): CartPackageItem {
            $cart = $this->resolveCartForCustomer->handle($customer);
            $lockedCart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();

            $existing = CartPackageItem::query()
                ->where('cart_id', $lockedCart->id)
                ->where('promotional_package_id', $package->id)
                ->lockForUpdate()
                ->first();

            $prospectiveQuantity = ($existing?->package_quantity ?? 0) + $packageQuantity;
            $quoted = $this->quoteCartPackages->handle(
                $lockedCart,
                lockAvailability: true,
                additionalPackage: $package,
                additionalQuantity: $prospectiveQuantity,
                excludeCartPackageItemId: $existing?->id,
            );

            if (! $quoted['can_checkout']) {
                throw ValidationException::withMessages([
                    'package' => $quoted['issues'][0] ?? 'This package cannot be added to your cart right now.',
                ]);
            }

            if ($existing !== null) {
                $existing->forceFill(['package_quantity' => $prospectiveQuantity])->save();

                return $existing->refresh();
            }

            return CartPackageItem::query()->create([
                'cart_id' => $lockedCart->id,
                'promotional_package_id' => $package->id,
                'package_quantity' => $prospectiveQuantity,
            ]);
        });
    }
}
