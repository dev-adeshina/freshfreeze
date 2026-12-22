<?php

namespace App\Domains\Inventory\Queries;

use App\Domains\Catalog\Models\ProductVariation;
use App\Domains\Inventory\Enums\InventoryBatchStatus;
use Illuminate\Support\Collection;

class ListInventoryStockSummary
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function handle(float $lowStockThreshold = 5.0): Collection
    {
        $today = now()->toDateString();

        $variations = ProductVariation::query()
            ->with(['product.category'])
            ->withSum(['inventoryBatches as usable_on_hand' => function ($query) use ($today): void {
                $query->where('status', InventoryBatchStatus::Active->value)
                    ->where(function ($expired) use ($today): void {
                        $expired->whereNull('expires_at')->orWhereDate('expires_at', '>=', $today);
                    });
            }], 'on_hand_quantity')
            ->withSum(['inventoryBatches as total_received' => function ($query): void {
                $query->where('status', '!=', InventoryBatchStatus::Closed->value);
            }], 'quantity_received')
            ->orderBy('product_id')
            ->orderBy('sort_order')
            ->get();

        return $variations->map(function (ProductVariation $variation) use ($lowStockThreshold): array {
            $usable = (float) ($variation->getAttribute('usable_on_hand') ?? 0);
            $received = (float) ($variation->getAttribute('total_received') ?? 0);

            return [
                'variation_id' => $variation->id,
                'product_id' => $variation->product_id,
                'product_name' => $variation->product?->name,
                'category_name' => $variation->product?->category?->name,
                'variation_name' => $variation->name,
                'sale_unit' => $variation->sale_unit->value,
                'sale_unit_label' => $variation->sale_unit->label(),
                'usable_on_hand' => number_format($usable, 2, '.', ''),
                'total_received' => number_format($received, 2, '.', ''),
                'is_low_stock' => $usable > 0 && $usable <= $lowStockThreshold,
                'is_out_of_stock' => $usable <= 0.0,
            ];
        })->values();
    }
}
