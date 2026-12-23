<?php

namespace App\Domains\Fulfillment\Queries;

use App\Domains\Fulfillment\Models\FulfillmentItemRecord;
use App\Domains\Inventory\Enums\PreOrderStatus;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Order\Models\Order;
use App\Domains\Payment\Enums\PaymentStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListFulfillmentOrders
{
    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function handle(?string $search = null): LengthAwarePaginator
    {
        return Order::query()
            ->whereIn('status', [
                OrderStatus::Accepted,
                OrderStatus::Picking,
                OrderStatus::Weighing,
                OrderStatus::Packing,
            ])
            ->whereHas('paymentTransactions', fn ($query) => $query->where('status', PaymentStatus::Success->value))
            ->whereDoesntHave('items', fn ($items) => $items
                ->where('is_pre_order', true)
                ->where(function ($preOrders): void {
                    $preOrders->whereDoesntHave('preOrder')
                        ->orWhereHas('preOrder', fn ($query) => $query->where('status', '!=', PreOrderStatus::Released->value));
                }))
            ->with([
                'items.fulfillmentRecord.picker',
                'items.fulfillmentRecord.packer',
                'items.fulfillmentRecord.measurements.recorder',
            ])
            ->when($search, function ($query, string $term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('order_number', 'like', "%{$term}%")
                        ->orWhere('customer_name', 'like', "%{$term}%")
                        ->orWhere('customer_phone', 'like', "%{$term}%");
                });
            })
            ->orderBy('created_at')
            ->paginate(20)
            ->withQueryString();
    }

    /**
     * @return array{id: int, state: string, picked_at: string|null, picked_by: string|null, measured_quantity: string|null, measurement_matches: bool, measurements: list<array{quantity: string, recorded_by: string, recorded_at: string|null}>, packed_at: string|null, packed_by: string|null}
     */
    public function summarizeItem(?FulfillmentItemRecord $record, string $requestedQuantity): array
    {
        $measurements = $record?->measurements->sortBy('id')->values() ?? collect();
        $latestMeasurement = $measurements->last();
        $matches = $latestMeasurement !== null
            && bccomp($latestMeasurement->measured_quantity, $requestedQuantity, 2) === 0;

        return [
            'id' => $record?->id ?? 0,
            'state' => $record?->packed_at !== null ? 'packed' : ($matches ? 'weighed' : ($record?->picked_at !== null ? 'picked' : 'to_pick')),
            'picked_at' => $record?->picked_at?->toIso8601String(),
            'picked_by' => $record?->picker?->name,
            'measured_quantity' => $latestMeasurement?->measured_quantity,
            'measurement_matches' => $matches,
            'measurements' => $measurements->map(fn ($measurement): array => [
                'quantity' => $measurement->measured_quantity,
                'recorded_by' => $measurement->recorder->name,
                'recorded_at' => $measurement->created_at?->toIso8601String(),
            ])->all(),
            'packed_at' => $record?->packed_at?->toIso8601String(),
            'packed_by' => $record?->packer?->name,
        ];
    }
}
