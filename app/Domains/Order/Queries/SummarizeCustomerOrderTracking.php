<?php

namespace App\Domains\Order\Queries;

use App\Domains\Delivery\Enums\DeliveryStatus;
use App\Domains\Order\Models\Order;

class SummarizeCustomerOrderTracking
{
    /**
     * @return array<string, mixed>
     */
    public function handle(Order $order): array
    {
        $order->loadMissing([
            'statusHistory',
            'deliveryAssignments.histories',
            'currentDeliveryAssignment.rider',
        ]);

        $timeline = $order->statusHistory->map(fn ($history): array => [
            'status' => $history->to_status->value,
            'status_label' => $history->to_status->label(),
            'occurred_at' => $history->created_at?->toIso8601String(),
            'sort_at' => $history->created_at?->format('U.u') ?? '',
            'sort_id' => $history->id,
        ]);

        foreach ($order->deliveryAssignments as $assignment) {
            foreach ($assignment->histories as $history) {
                if ($history->to_status !== DeliveryStatus::OnTheWay) {
                    continue;
                }

                $timeline->push([
                    'status' => $history->to_status->value,
                    'status_label' => $history->to_status->label(),
                    'occurred_at' => $history->created_at?->toIso8601String(),
                    'sort_at' => $history->created_at?->format('U.u') ?? '',
                    'sort_id' => $history->id,
                ]);
            }
        }

        $assignment = $order->currentDeliveryAssignment;
        $whatsappPhone = preg_replace('/\D+/', '', $assignment?->rider->phone ?? '') ?? '';

        if (str_starts_with($whatsappPhone, '0')) {
            $whatsappPhone = '234'.substr($whatsappPhone, 1);
        }

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'created_at' => $order->created_at?->toIso8601String(),
            'timeline' => $timeline
                ->sort(fn (array $left, array $right): int => [$left['sort_at'], $left['sort_id']] <=> [$right['sort_at'], $right['sort_id']])
                ->values()
                ->map(fn (array $event): array => [
                    'status' => $event['status'],
                    'status_label' => $event['status_label'],
                    'occurred_at' => $event['occurred_at'],
                ])
                ->all(),
            'delivery' => [
                'status' => $assignment?->status->value,
                'status_label' => $assignment?->status->label(),
                'estimated_delivery_at' => $assignment?->estimated_delivery_at?->toIso8601String(),
                'rider' => $assignment === null ? null : [
                    'name' => $assignment->rider->name,
                    'phone' => $assignment->rider->phone,
                    'whatsapp_url' => 'https://wa.me/'.$whatsappPhone,
                ],
            ],
        ];
    }
}
