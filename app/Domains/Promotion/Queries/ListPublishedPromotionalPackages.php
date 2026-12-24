<?php

namespace App\Domains\Promotion\Queries;

use App\Domains\Promotion\Enums\PromotionalPackageStatus;
use App\Domains\Promotion\Models\PromotionalPackage;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class ListPublishedPromotionalPackages
{
    public function __construct(private readonly QuotePromotionalPackage $quotePromotionalPackage) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function handle(?int $limit = null): array
    {
        $now = now();

        $query = PromotionalPackage::query()
            ->where('status', PromotionalPackageStatus::Published->value)
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('publish_starts_at')->orWhere('publish_starts_at', '<=', $now);
            })
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('publish_ends_at')->orWhere('publish_ends_at', '>=', $now);
            })
            ->with('items.variation.product.category', 'items.variation.price')
            ->orderBy('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()->map(fn (PromotionalPackage $package): array => $this->present(
            $this->quotePromotionalPackage->handle($package),
            $package,
            $now,
        ))->values()->all();
    }

    /**
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>
     */
    public function present(array $quote, ?PromotionalPackage $package = null, ?CarbonInterface $now = null): array
    {
        $package ??= $quote['package'];

        return [
            'id' => $package->id,
            'name' => $package->name,
            'slug' => $package->slug,
            'description' => $package->description,
            'status' => $package->status->value,
            'status_label' => $package->status->label(),
            'publish_starts_at' => $package->publish_starts_at?->toIso8601String(),
            'publish_ends_at' => $package->publish_ends_at?->toIso8601String(),
            'discount_type' => $quote['discount_type'],
            'discount_value' => $quote['discount_value'],
            'discount_label' => $package->discount_type->label(),
            'regular_unit_price_kobo' => $quote['regular_unit_price_kobo'],
            'regular_unit_price_formatted' => $quote['regular_unit_price_formatted'],
            'discount_per_unit_kobo' => $quote['discount_per_unit_kobo'],
            'discount_per_unit_formatted' => $quote['discount_per_unit_formatted'],
            'unit_price_kobo' => $quote['unit_price_kobo'],
            'unit_price_formatted' => $quote['unit_price_formatted'],
            'currency' => $quote['currency'],
            'contents' => $quote['contents'],
            'is_available' => $quote['is_available'],
            'issues' => $quote['issues'],
            'is_publicly_available' => $package->isPubliclyAvailable($now),
        ];
    }
}
