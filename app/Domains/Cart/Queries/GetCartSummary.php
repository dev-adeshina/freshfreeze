<?php

namespace App\Domains\Cart\Queries;

use App\Domains\Cart\Actions\ResolveCartForCustomer;
use App\Domains\Inventory\Queries\ListInventoryAvailability;
use App\Domains\Pricing\Queries\QuoteVariationPrice;
use App\Domains\Pricing\Support\KoboMoney;
use App\Domains\Promotion\Queries\QuoteCartPackages;
use App\Models\User;

class GetCartSummary
{
    public function __construct(
        private readonly ResolveCartForCustomer $resolveCartForCustomer,
        private readonly QuoteVariationPrice $quoteVariationPrice,
        private readonly ListInventoryAvailability $listInventoryAvailability,
        private readonly QuoteCartPackages $quoteCartPackages,
    ) {}

    /**
     * @return array{
     *   id:int,
     *   items:list<array<string,mixed>>,
     *   packages:list<array<string,mixed>>,
     *   item_count:int,
     *   subtotal_kobo:int,
     *   subtotal_formatted:string,
     *   discount_kobo:int,
     *   discount_formatted:string,
     *   total_kobo:int,
     *   total_formatted:string,
     *   currency:string,
     *   has_issues:bool,
     *   can_checkout:bool
     * }
     */
    public function handle(User $customer): array
    {
        $cart = $this->resolveCartForCustomer->handle($customer);
        $cart->load([
            'items' => fn ($query) => $query->orderBy('id'),
            'items.variation.product.category',
            'items.variation.price',
        ]);

        $variationIds = $cart->items->pluck('product_variation_id')->map(fn ($id) => (int) $id)->all();
        $availabilityByVariation = $variationIds === []
            ? []
            : $this->listInventoryAvailability->handle($variationIds);

        $items = [];
        $subtotalKobo = 0;
        $hasIssues = false;

        foreach ($cart->items as $item) {
            $variation = $item->variation;
            $product = $variation?->product;
            $category = $product?->category;
            $availability = $availabilityByVariation[$item->product_variation_id] ?? [
                'usable_on_hand' => '0.00',
                'reserved_quantity' => '0.00',
                'available_quantity' => '0.00',
                'in_stock' => false,
            ];

            $issues = [];
            $isPublished = $variation !== null
                && $variation->is_active
                && $product !== null
                && $category !== null
                && $product->is_published
                && $category->is_active;

            if (! $isPublished) {
                $issues[] = 'This product is no longer available.';
            }

            $quantity = bcadd((string) $item->quantity, '0', 2);
            $min = $variation ? bcadd((string) $variation->min_quantity, '0', 2) : null;
            $max = $variation?->max_quantity !== null ? bcadd((string) $variation->max_quantity, '0', 2) : null;
            $step = $variation ? bcadd((string) $variation->step_quantity, '0', 2) : null;

            if ($variation !== null && $min !== null && bccomp($quantity, $min, 2) < 0) {
                $issues[] = "Minimum quantity is {$this->formatQty($min)} {$variation->sale_unit->value}.";
            }

            if ($variation !== null && $max !== null && bccomp($quantity, $max, 2) > 0) {
                $issues[] = "Maximum quantity is {$this->formatQty($max)} {$variation->sale_unit->value}.";
            }

            if ($variation !== null && $min !== null && $step !== null) {
                $offset = bcsub($quantity, $min, 2);
                $remainder = bcmod($this->toScaleInt($offset), $this->toScaleInt($step));
                if ($remainder !== '0') {
                    $issues[] = "Quantity must follow {$this->formatQty($step)} {$variation->sale_unit->value} increments.";
                }
            }

            $quote = $variation !== null ? $this->quoteVariationPrice->handle($variation) : null;
            if ($isPublished && $quote === null) {
                $issues[] = 'Current price is unavailable.';
            }

            $inStockForQuantity = $availability['in_stock'] === true && bccomp($quantity, $availability['available_quantity'], 2) <= 0;
            $isPreOrder = false;

            if ($isPublished && $quote !== null) {
                if ($inStockForQuantity) {
                    $isPreOrder = false;
                } elseif ($product?->is_pre_order_eligible) {
                    $isPreOrder = true;
                } else {
                    $issues[] = 'Requested quantity is currently unavailable and this item is not eligible for pre-order.';
                }
            }

            $unitPriceKobo = $quote?->unitPriceKobo;
            $lineTotalKobo = $unitPriceKobo !== null ? (int) bcmul((string) $unitPriceKobo, $quantity, 0) : 0;

            if ($issues === [] && $unitPriceKobo !== null) {
                $subtotalKobo += $lineTotalKobo;
            } else {
                $hasIssues = $hasIssues || $issues !== [];
            }

            $items[] = [
                'id' => $item->id,
                'product_variation_id' => $item->product_variation_id,
                'quantity' => $quantity,
                'unit_price_kobo' => $unitPriceKobo,
                'unit_price_formatted' => $unitPriceKobo !== null ? KoboMoney::format($unitPriceKobo) : null,
                'line_total_kobo' => $unitPriceKobo !== null ? $lineTotalKobo : null,
                'line_total_formatted' => $unitPriceKobo !== null ? KoboMoney::format($lineTotalKobo) : null,
                'currency' => KoboMoney::CURRENCY,
                'is_pre_order' => $isPreOrder,
                'in_stock' => $inStockForQuantity,
                'availability' => $availability,
                'issues' => $issues,
                'product' => $product ? [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'image_url' => $product->image_url,
                    'is_published' => $product->is_published,
                    'is_pre_order_eligible' => $product->is_pre_order_eligible,
                ] : null,
                'variation' => $variation ? [
                    'id' => $variation->id,
                    'name' => $variation->name,
                    'sale_unit' => $variation->sale_unit->value,
                    'sale_unit_label' => $variation->sale_unit->label(),
                    'min_quantity' => $min,
                    'max_quantity' => $max,
                    'step_quantity' => $step,
                    'is_active' => $variation->is_active,
                ] : null,
            ];

            if ($issues !== []) {
                $hasIssues = true;
            }
        }

        $packageQuote = $this->quoteCartPackages->handle($cart);
        $subtotalKobo += $packageQuote['regular_total_kobo'];
        $discountKobo = min($packageQuote['discount_kobo'], $subtotalKobo);
        $totalKobo = $subtotalKobo - $discountKobo;

        $packages = array_map(fn (array $line): array => [
            'id' => $line['id'],
            'package_id' => $line['package_id'],
            'name' => $line['quote']['name'],
            'slug' => $line['quote']['slug'],
            'description' => $line['quote']['description'],
            'package_quantity' => $line['package_quantity'],
            'regular_total_kobo' => $line['regular_total_kobo'],
            'regular_total_formatted' => KoboMoney::format($line['regular_total_kobo']),
            'discount_kobo' => $line['discount_kobo'],
            'discount_formatted' => KoboMoney::format($line['discount_kobo']),
            'line_total_kobo' => $line['line_total_kobo'],
            'line_total_formatted' => KoboMoney::format($line['line_total_kobo']),
            'unit_price_kobo' => $line['quote']['unit_price_kobo'],
            'unit_price_formatted' => $line['quote']['unit_price_formatted'],
            'currency' => KoboMoney::CURRENCY,
            'contents' => $line['quote']['contents'],
            'issues' => $line['issues'],
            'is_available' => $line['is_available'],
        ], $packageQuote['lines']);

        if ($packageQuote['issues'] !== []) {
            $hasIssues = true;
        }

        return [
            'id' => $cart->id,
            'items' => $items,
            'packages' => $packages,
            'item_count' => count($items) + count($packages),
            'subtotal_kobo' => $subtotalKobo,
            'subtotal_formatted' => KoboMoney::format($subtotalKobo),
            'discount_kobo' => $discountKobo,
            'discount_formatted' => KoboMoney::format($discountKobo),
            'total_kobo' => $totalKobo,
            'total_formatted' => KoboMoney::format($totalKobo),
            'currency' => KoboMoney::CURRENCY,
            'has_issues' => $hasIssues,
            'can_checkout' => ! $hasIssues && (count($items) + count($packages)) > 0,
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
