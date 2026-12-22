<?php

namespace App\Domains\Inventory\Queries;

use App\Domains\Inventory\Enums\InventoryBatchStatus;
use App\Domains\Inventory\Models\InventoryBatch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListInventoryBatches
{
    /**
     * @return LengthAwarePaginator<int, InventoryBatch>
     */
    public function handle(?string $search = null, ?string $status = null): LengthAwarePaginator
    {
        $query = InventoryBatch::query()
            ->with(['variation.product.category', 'location', 'receiver'])
            ->withCount('movements')
            ->latest('received_at')
            ->latest('id');

        if ($search !== null && $search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('batch_code', 'like', "%{$search}%")
                    ->orWhere('supplier_name', 'like', "%{$search}%")
                    ->orWhereHas('variation', fn ($variation) => $variation
                        ->where('name', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($product) => $product->where('name', 'like', "%{$search}%")));
            });
        }

        if ($status !== null && $status !== '' && InventoryBatchStatus::tryFrom($status) instanceof InventoryBatchStatus) {
            $query->where('status', $status);
        }

        return $query->paginate(20)->withQueryString();
    }
}
