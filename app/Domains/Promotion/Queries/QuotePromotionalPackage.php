<?php

namespace App\Domains\Promotion\Queries;

use App\Domains\Inventory\Queries\ListInventoryAvailability;
use App\Domains\Pricing\Queries\QuoteVariationPrice;
use App\Domains\Pricing\Support\KoboMoney;
use App\Domains\Promotion\Enums\PackageDiscountType;
use App\Domains\Promotion\Models\PromotionalPackage;
use Illuminate\Validation\ValidationException;

/**
 * Compute the authoritative package price and full-stock availability from current
 * catalogue prices and inventory records. Never trusts client-supplied amounts.
 */
class QuotePromotionalPackage
{
    public function __construct(
        private readonly QuoteVariationPrice $quoteVariationPrice,
        private readonly ListInventoryAvailability $listInventoryAvailability,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(
        PromotionalPackage $package,
        int $packageQuantity = 1,
        bool $lockAvailability = false,
        bool $checkStock = true,
    ): array {
        if ($packageQuantity < 1) {
            throw ValidationException::withMessages([
                'package_quantity' => 'Package quantity must be at least 1.',
            ]);
        }

        $package->loadMissing(['items.variation.product.category', 'items.variation.price']);

        $issues = [];

        if (! $package->isPubliclyAvailable()) {
            $issues[] = 'This package is not currently available.';
        }

        if ($package->items->isEmpty()) {
            $issues[] = 'This package has no configured items.';
        }

        $variationIds = $package->items
            ->pluck('product_variation_id')
            ->map(fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();

        $availabilityByVariation = $variationIds === []
            ? []
            : $this->listInventoryAvailability->handle($variationIds, lock: $lockAvailability);

        $regularUnitPriceKobo = 0;
        $requiredByVariation = [];
        $contents = [];

        foreach ($package->items as $item) {
            $variation = $item->variation;
            $product = $variation?->product;
            $category = $product?->category;
            $isPublished = $variation !== null
                && $variation->is_active
                && $product !== null
                && $category !== null
                && $product->is_published
                && $category->is_active;

            $quote = $variation !== null && $isPublished
                ? $this->quoteVariationPrice->handle($variation)
                : null;

            if (! $isPublished) {
                $issues[] = 'A required package item is no longer available.';
            } elseif ($quote === null) {
                $issues[] = 'A required package item has no active price.';
            }

            $perPackageQuantity = (string) $item->quantity;
            $totalQuantity = bcmul($perPackageQuantity, (string) $packageQuantity, 2);
            $unitPriceKobo = $quote?->unitPriceKobo;
            $lineTotalKobo = $unitPriceKobo !== null
                ? (int) bcmul((string) $unitPriceKobo, $totalQuantity, 0)
                : 0;

            if ($unitPriceKobo !== null) {
                $regularUnitPriceKobo += (int) bcmul((string) $unitPriceKobo, $perPackageQuantity, 0);
            }

            $variationId = (int) $item->product_variation_id;
            $requiredByVariation[$variationId] = bcadd(
                $requiredByVariation[$variationId] ?? '0.00',
                $totalQuantity,
                2,
            );

            $availability = $availabilityByVariation[$variationId] ?? [
                'usable_on_hand' => '0.00',
                'reserved_quantity' => '0.00',
                'available_quantity' => '0.00',
                'in_stock' => false,
            ];

            $enoughStock = bccomp($totalQuantity, $availability['available_quantity'], 2) <= 0;

            if ($checkStock && ! $enoughStock) {
                $issues[] = 'Required package items are not fully in stock.';
            }

            $contents[] = [
                'product_variation_id' => $variationId,
                'product_id' => $product?->id,
                'product_name' => $product?->name ?? 'Unavailable product',
                'variation_name' => $variation?->name ?? 'Unavailable variation',
                'sale_unit' => $variation?->sale_unit->value ?? '',
                'quantity_per_package' => $perPackageQuantity,
                'quantity' => $totalQuantity,
                'unit_price_kobo' => $unitPriceKobo,
                'unit_price_formatted' => $unitPriceKobo !== null ? KoboMoney::format($unitPriceKobo) : null,
                'line_total_kobo' => $lineTotalKobo,
                'line_total_formatted' => $unitPriceKobo !== null ? KoboMoney::format($lineTotalKobo) : null,
                'availability' => $availability,
                'in_stock' => $enoughStock,
            ];
        }

        $issues = array_values(array_unique($issues));

        $discountPerUnitKobo = $this->calculateDiscountKobo($package, $regularUnitPriceKobo);
        $unitPriceKobo = $regularUnitPriceKobo - $discountPerUnitKobo;
        $regularTotalKobo = $regularUnitPriceKobo * $packageQuantity;
        $discountKobo = min($discountPerUnitKobo * $packageQuantity, $regularTotalKobo);
        $lineTotalKobo = $regularTotalKobo - $discountKobo;

        return [
            'package' => $package,
            'package_id' => $package->id,
            'name' => $package->name,
            'slug' => $package->slug,
            'description' => $package->description,
            'status' => $package->status->value,
            'discount_type' => $package->discount_type->value,
            'discount_value' => (string) $package->discount_value,
            'package_quantity' => $packageQuantity,
            'regular_unit_price_kobo' => $regularUnitPriceKobo,
            'regular_unit_price_formatted' => $regularUnitPriceKobo > 0 ? KoboMoney::format($regularUnitPriceKobo) : null,
            'discount_per_unit_kobo' => $discountPerUnitKobo,
            'discount_per_unit_formatted' => KoboMoney::format($discountPerUnitKobo),
            'unit_price_kobo' => $unitPriceKobo,
            'unit_price_formatted' => $regularUnitPriceKobo > 0 ? KoboMoney::format($unitPriceKobo) : null,
            'regular_total_kobo' => $regularTotalKobo,
            'discount_kobo' => $discountKobo,
            'discount_formatted' => KoboMoney::format($discountKobo),
            'line_total_kobo' => $lineTotalKobo,
            'line_total_formatted' => $regularUnitPriceKobo > 0 ? KoboMoney::format($lineTotalKobo) : null,
            'currency' => KoboMoney::CURRENCY,
            'contents' => $contents,
            'required_by_variation' => $requiredByVariation,
            'is_available' => $issues === [],
            'issues' => $issues,
        ];
    }

    private function calculateDiscountKobo(PromotionalPackage $package, int $regularUnitPriceKobo): int
    {
        $discountValue = (string) $package->discount_value;

        $discountKobo = match ($package->discount_type) {
            PackageDiscountType::Percentage => (int) bcmul(
                (string) $regularUnitPriceKobo,
                bcdiv($discountValue, '100', 8),
                0,
            ),
            PackageDiscountType::Fixed => (int) bcmul($discountValue, '100', 0),
        };

        return max(0, min($discountKobo, $regularUnitPriceKobo));
    }
}
