<?php

namespace App\Domains\Order\Queries;

use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListOrders
{
    /**
     * @param  array{q?: string|null, status?: string|null}  $filters
     * @return LengthAwarePaginator<int, Order>
     */
    public function handle(array $filters): LengthAwarePaginator
    {
        return Order::query()
            ->with(['items', 'paymentTransactions'])
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('order_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }

    /**
     * @return list<array{id: string, label: string}>
     */
    public function statusOptions(): array
    {
        return array_map(
            fn (OrderStatus $status): array => ['id' => $status->value, 'label' => $status->label()],
            OrderStatus::cases(),
        );
    }
}
