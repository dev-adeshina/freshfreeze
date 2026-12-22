<?php

namespace App\Domains\Inventory\Queries;

use App\Domains\Inventory\Models\InventoryMovement;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListInventoryMovements
{
    /**
     * @return LengthAwarePaginator<int, InventoryMovement>
     */
    public function handle(?int $batchId = null): LengthAwarePaginator
    {
        $query = InventoryMovement::query()
            ->with(['batch.variation.product', 'location', 'recorder'])
            ->latest('recorded_at')
            ->latest('id');

        if ($batchId !== null) {
            $query->where('inventory_batch_id', $batchId);
        }

        return $query->paginate(25)->withQueryString();
    }
}
