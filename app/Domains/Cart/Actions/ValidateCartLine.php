<?php

namespace App\Domains\Cart\Actions;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Queries\ListInventoryAvailability;
use App\Domains\Inventory\Support\InventoryQuantity;
use App\Domains\Pricing\Queries\QuoteVariationPrice;
use Illuminate\Validation\ValidationException;

class ValidateCartLine
{
    public function __construct(
        private readonly QuoteVariationPrice $quoteVariationPrice,
        private readonly ListInventoryAvailability $listInventoryAvailability,
    ) {}

    /**
     * @return array{
     *   variation: ProductVariation,
     *   quantity: string,
     *   unit_price_kobo: int,
     *   line_total_kobo: int,
     *   availability: array{usable_on_hand:string,reserved_quantity:string,available_quantity:string,in_stock:bool},
     *   is_pre_order: bool
     * }
     */
    public function handle(ProductVariation $variation, mixed $quantity): array
    {
        $variation->loadMissing(['product.category', 'price']);

        $product = $variation->product;
        $category = $product?->category;

        if (! $variation->is_active || $product === null || $category === null || ! $product->is_published || ! $category->is_active) {
            throw ValidationException::withMessages([
                'product_variation_id' => 'This product is no longer available.',
            ]);
        }

        $normalized = InventoryQuantity::normalize($quantity, 'quantity', allowZero: false);
        $min = InventoryQuantity::normalize($variation->min_quantity, 'quantity', allowZero: false);
        $max = $variation->max_quantity !== null
            ? InventoryQuantity::normalize($variation->max_quantity, 'quantity', allowZero: false)
            : null;
        $step = InventoryQuantity::normalize($variation->step_quantity, 'quantity', allowZero: false);

        if (bccomp($normalized, $min, 2) < 0) {
            throw ValidationException::withMessages([
                'quantity' => "Quantity must be at least {$this->formatQty($min)} {$variation->sale_unit->value}.",
            ]);
        }

        if ($max !== null && bccomp($normalized, $max, 2) > 0) {
            throw ValidationException::withMessages([
                'quantity' => "Quantity must not exceed {$this->formatQty($max)} {$variation->sale_unit->value}.",
            ]);
        }

        $offset = bcsub($normalized, $min, 2);
        $remainder = bcmod($this->toScaleInt($offset), $this->toScaleInt($step));

        if ($remainder !== '0') {
            throw ValidationException::withMessages([
                'quantity' => "Quantity must follow {$this->formatQty($step)} {$variation->sale_unit->value} increments.",
            ]);
        }

        $quote = $this->quoteVariationPrice->handle($variation);

        if ($quote === null) {
            throw ValidationException::withMessages([
                'product_variation_id' => 'This product does not have an active price yet.',
            ]);
        }

        $availability = $this->listInventoryAvailability->forVariation($variation->id);
        $inStock = $availability['in_stock'] === true && bccomp($normalized, $availability['available_quantity'], 2) <= 0;
        $isPreOrder = ! $inStock && $product->is_pre_order_eligible;

        if (! $inStock && ! $isPreOrder) {
            throw ValidationException::withMessages([
                'quantity' => $product->is_pre_order_eligible
                    ? 'Requested quantity is not available right now.'
                    : 'This item is currently out of stock and not available for pre-order.',
            ]);
        }

        $lineTotalKobo = (int) bcmul((string) $quote->unitPriceKobo, $normalized, 0);

        return [
            'variation' => $variation,
            'quantity' => $normalized,
            'unit_price_kobo' => $quote->unitPriceKobo,
            'line_total_kobo' => $lineTotalKobo,
            'availability' => $availability,
            'is_pre_order' => $isPreOrder,
        ];
    }

    private function formatQty(string $value): string
    {
        $trimmed = rtrim(rtrim($value, '0'), '.');

        return $trimmed === '' ? '0' : $trimmed;
    }

    private function toScaleInt(string $value): string
    {
        $normalized = bcadd($value, '0', 2);
        $parts = explode('.', $normalized);
        $whole = $parts[0];
        $fraction = $parts[1] ?? '00';

        return ltrim($whole.$fraction, '0') ?: '0';
    }
}
