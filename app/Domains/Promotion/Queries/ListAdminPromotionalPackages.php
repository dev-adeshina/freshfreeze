<?php

namespace App\Domains\Promotion\Queries;

use App\Domains\Promotion\Models\PromotionalPackage;

class ListAdminPromotionalPackages
{
    public function __construct(
        private readonly QuotePromotionalPackage $quotePromotionalPackage,
        private readonly ListPublishedPromotionalPackages $listPublishedPromotionalPackages,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function handle(): array
    {
        return PromotionalPackage::query()
            ->with(['items.variation.product.category', 'items.variation.price', 'creator', 'updater'])
            ->latest('id')
            ->get()
            ->map(fn (PromotionalPackage $package): array => $this->listPublishedPromotionalPackages->present(
                $this->quotePromotionalPackage->handle($package, checkStock: false),
                $package,
            ))->values()->all();
    }
}
