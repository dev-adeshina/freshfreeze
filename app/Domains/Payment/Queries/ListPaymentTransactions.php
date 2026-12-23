<?php

namespace App\Domains\Payment\Queries;

use App\Domains\Payment\Models\PaymentTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPaymentTransactions
{
    /**
     * @return LengthAwarePaginator<PaymentTransaction>
     */
    public function handle(?string $status = null): LengthAwarePaginator
    {
        return PaymentTransaction::query()
            ->with(['order:id,order_number', 'customer:id,name,phone', 'verifier:id,name'])
            ->when($status !== null && $status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();
    }
}
