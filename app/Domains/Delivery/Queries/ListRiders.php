<?php

namespace App\Domains\Delivery\Queries;

use App\Domains\Delivery\Models\Rider;
use Illuminate\Database\Eloquent\Collection;

class ListRiders
{
    /**
     * @return Collection<int, Rider>
     */
    public function handle(): Collection
    {
        return Rider::query()
            ->withCount([
                'assignments as completed_deliveries_count' => fn ($query) => $query->where('status', 'delivered'),
            ])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }
}
