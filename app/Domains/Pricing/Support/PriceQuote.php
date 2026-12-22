<?php

namespace App\Domains\Pricing\Support;

use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Immutable price snapshot captured for cart/order calculations.
 * Later catalogue price edits cannot mutate an already captured quote.
 */
final readonly class PriceQuote
{
    public function __construct(
        public int $productVariationId,
        public int $unitPriceKobo,
        public CarbonInterface $effectiveAt,
        public string $currency = KoboMoney::CURRENCY,
    ) {}

    /**
     * Calculate the line total in kobo for a decimal (2 dp) quantity without floats.
     */
    public function lineTotalKobo(string $quantity): int
    {
        if (preg_match('/^\d+(\.\d{1,2})?$/', $quantity) !== 1 || bccomp($quantity, '0.00', 2) <= 0) {
            throw new InvalidArgumentException('Quantity must be a positive number with at most two decimal places.');
        }

        return (int) bcadd(bcmul($quantity, (string) $this->unitPriceKobo, 2), '0.50', 0);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'product_variation_id' => $this->productVariationId,
            'unit_price_kobo' => $this->unitPriceKobo,
            'unit_price_formatted' => KoboMoney::format($this->unitPriceKobo),
            'currency' => $this->currency,
            'effective_at' => $this->effectiveAt->toIso8601String(),
        ];
    }
}
