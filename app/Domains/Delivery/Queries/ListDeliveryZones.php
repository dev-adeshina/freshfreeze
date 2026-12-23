<?php

namespace App\Domains\Delivery\Queries;

use App\Domains\Delivery\Models\DeliveryZone;
use Illuminate\Database\Eloquent\Collection;

class ListDeliveryZones
{
    /**
     * @return Collection<int, DeliveryZone>
     */
    public function handle(bool $activeOnly = false): Collection
    {
        return DeliveryZone::query()
            ->when($activeOnly, fn ($query) => $query->active())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
