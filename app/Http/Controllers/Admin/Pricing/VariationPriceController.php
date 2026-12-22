<?php

namespace App\Http\Controllers\Admin\Pricing;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Pricing\Actions\SetVariationPrice;
use App\Domains\Pricing\Support\KoboMoney;
use App\Http\Requests\Admin\UpdateVariationPriceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;

class VariationPriceController
{
    public function update(
        UpdateVariationPriceRequest $request,
        ProductVariation $variation,
        SetVariationPrice $setVariationPrice,
    ): RedirectResponse {
        $validated = $request->validated();
        $priceKobo = KoboMoney::parseNairaInput($validated['price'], 'price');
        $effectiveAt = isset($validated['effective_at']) ? Carbon::parse($validated['effective_at']) : null;

        $setVariationPrice->handle(
            $request->user('staff'),
            $variation,
            $priceKobo,
            $effectiveAt,
        );

        return redirect()->route('admin.products.show', $variation->product_id)
            ->with('status', 'Selling price updated.');
    }
}
