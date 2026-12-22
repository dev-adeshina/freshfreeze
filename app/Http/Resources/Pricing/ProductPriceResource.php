<?php

namespace App\Http\Resources\Pricing;

use App\Domains\Pricing\Models\ProductPrice;
use App\Domains\Pricing\Support\KoboMoney;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductPrice */
class ProductPriceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'price_kobo' => $this->price_kobo,
            'currency' => KoboMoney::CURRENCY,
            'formatted' => KoboMoney::format($this->price_kobo),
            'effective_at' => $this->effective_at?->toIso8601String(),
        ];
    }
}
