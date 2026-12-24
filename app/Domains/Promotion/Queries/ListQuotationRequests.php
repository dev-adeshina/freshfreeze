<?php

namespace App\Domains\Promotion\Queries;

use App\Domains\Promotion\Models\QuotationRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ListQuotationRequests
{
    /**
     * Staff with promotions.manage see every request; customers see only their own.
     *
     * @return Collection<int, QuotationRequest>
     */
    public function handle(?User $viewer = null): Collection
    {
        $query = QuotationRequest::query()->with('reviewer')->latest('id');

        if ($viewer !== null && $viewer->isStaff() && $viewer->is_active && $viewer->hasPermission('promotions.manage')) {
            return $query->get();
        }

        if ($viewer !== null && $viewer->isCustomer() && $viewer->is_active) {
            return $query->where('customer_id', $viewer->id)->get();
        }

        return new Collection;
    }
}
