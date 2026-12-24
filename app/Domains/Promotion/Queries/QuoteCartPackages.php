<?php

namespace App\Domains\Promotion\Queries;

use App\Domains\Cart\Models\Cart;
use App\Domains\Inventory\Queries\ListInventoryAvailability;
use App\Domains\Promotion\Models\CartPackageItem;
use App\Domains\Promotion\Models\PromotionalPackage;

/**
 * Aggregate authoritative pricing and full-stock checks for every package in a cart,
 * taking into account ordinary cart lines that consume the same variations.
 */
class QuoteCartPackages
{
    public function __construct(
        private readonly QuotePromotionalPackage $quotePromotionalPackage,
        private readonly ListInventoryAvailability $listInventoryAvailability,
    ) {}

    /**
     * @return array{
     *   lines: list<array{id:int|null, package_id:int, package_quantity:int, regular_total_kobo:int, discount_kobo:int, line_total_kobo:int, issues:list<string>, is_available:bool, quote:array<string,mixed>}>,
     *   regular_total_kobo: int,
     *   discount_kobo: int,
     *   required_by_variation: array<int, string>,
     *   issues: list<string>,
     *   can_checkout: bool
     * }
     */
    public function handle(
        Cart $cart,
        bool $lockAvailability = false,
        ?PromotionalPackage $additionalPackage = null,
        ?int $additionalQuantity = null,
        ?int $excludeCartPackageItemId = null,
        array $skipRegularCartItemIds = [],
    ): array {
        $cart->loadMissing([
            'items.variation.product.category',
            'packageItems.package.items.variation.product.category',
            'packageItems.package.items.variation.price',
        ]);

        $entries = $cart->packageItems
            ->when($excludeCartPackageItemId !== null, fn ($items) => $items->reject(
                fn (CartPackageItem $item): bool => $item->id === $excludeCartPackageItemId,
            ))
            ->map(fn (CartPackageItem $item): array => [
                'id' => $item->id,
                'package' => $item->package,
                'quantity' => (int) $item->package_quantity,
            ])
            ->values()
            ->all();

        if ($additionalPackage !== null && $additionalQuantity !== null) {
            $entries[] = [
                'id' => null,
                'package' => $additionalPackage,
                'quantity' => $additionalQuantity,
            ];
        }

        $regularCartItems = $cart->items->reject(
            fn ($item): bool => in_array((int) $item->id, $skipRegularCartItemIds, true),
        );

        $quotedLines = [];
        $requiredByVariation = [];
        $regularTotalKobo = 0;
        $discountKobo = 0;
        $variationIds = $regularCartItems
            ->pluck('product_variation_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        foreach ($entries as $entry) {
            /** @var PromotionalPackage $package */
            $package = $entry['package'];
            $quantity = (int) $entry['quantity'];
            $quote = $this->quotePromotionalPackage->handle(
                $package,
                $quantity,
                lockAvailability: false,
                checkStock: false,
            );

            foreach ($quote['required_by_variation'] as $variationId => $requiredQuantity) {
                $variationIds[] = (int) $variationId;
                $requiredByVariation[$variationId] = bcadd(
                    $requiredByVariation[$variationId] ?? '0.00',
                    (string) $requiredQuantity,
                    2,
                );
            }

            $regularTotalKobo += (int) $quote['regular_total_kobo'];
            $discountKobo += (int) $quote['discount_kobo'];
            $quotedLines[] = [
                'id' => $entry['id'],
                'package_id' => $package->id,
                'package_quantity' => $quantity,
                'regular_total_kobo' => (int) $quote['regular_total_kobo'],
                'discount_kobo' => (int) $quote['discount_kobo'],
                'line_total_kobo' => (int) $quote['line_total_kobo'],
                'quote' => $quote,
            ];
        }

        ksort($requiredByVariation, SORT_NUMERIC);
        $variationIds = array_values(array_unique(array_map('intval', $variationIds)));
        sort($variationIds);
        $availability = $variationIds === []
            ? []
            : $this->listInventoryAvailability->handle($variationIds, lock: $lockAvailability);

        $regularStockByVariation = [];

        foreach ($regularCartItems as $cartItem) {
            $variationId = (int) $cartItem->product_variation_id;
            $quantity = (string) $cartItem->quantity;
            $available = $availability[$variationId]['available_quantity'] ?? '0.00';
            $isPreOrder = $cartItem->variation !== null
                && $cartItem->variation->product !== null
                && $cartItem->variation->product->is_pre_order_eligible
                && bccomp($quantity, $available, 2) > 0;

            if ($isPreOrder) {
                continue;
            }

            $regularStockByVariation[$variationId] = bcadd(
                $regularStockByVariation[$variationId] ?? '0.00',
                $quantity,
                2,
            );
        }

        $lines = [];
        $issues = [];

        foreach ($quotedLines as $line) {
            $lineIssues = $line['quote']['issues'];

            foreach ($line['quote']['contents'] as $content) {
                $variationId = (int) $content['product_variation_id'];
                $totalRequired = bcadd(
                    (string) $content['quantity'],
                    $regularStockByVariation[$variationId] ?? '0.00',
                    2,
                );
                $available = $availability[$variationId]['available_quantity'] ?? '0.00';

                if (bccomp($totalRequired, $available, 2) > 0) {
                    $lineIssues[] = 'Insufficient stock for '.$content['product_name'].' — '.$content['variation_name'].'.';
                }
            }

            $lineIssues = array_values(array_unique($lineIssues));
            $line['issues'] = $lineIssues;
            $line['is_available'] = $lineIssues === [];
            $issues = array_merge($issues, $lineIssues);
            $lines[] = $line;
        }

        $issues = array_values(array_unique($issues));

        return [
            'lines' => $lines,
            'regular_total_kobo' => $regularTotalKobo,
            'discount_kobo' => min($discountKobo, $regularTotalKobo),
            'required_by_variation' => $requiredByVariation,
            'issues' => $issues,
            'can_checkout' => $issues === [],
        ];
    }
}
