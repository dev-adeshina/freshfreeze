<?php

namespace App\Domains\Communication\Support;

use App\Domains\Order\Enums\OrderStatus;

class CustomerNotificationContent
{
    /**
     * @return array{type: string, title: string, message: string}
     */
    public function orderStatus(string $orderNumber, OrderStatus $status): array
    {
        return [
            'type' => 'order_status',
            'title' => "Order {$orderNumber} update",
            'message' => "Your order is now {$status->label()}.",
        ];
    }

    /**
     * @return array{type: string, title: string, message: string}
     */
    public function paymentVerified(string $orderNumber): array
    {
        return [
            'type' => 'payment_verified',
            'title' => "Payment confirmed for {$orderNumber}",
            'message' => 'Your payment has been verified and your order is being processed.',
        ];
    }

    /**
     * @return array{type: string, title: string, message: string}
     */
    public function riderAssigned(string $orderNumber, string $riderName): array
    {
        return [
            'type' => 'rider_assigned',
            'title' => "Delivery update for {$orderNumber}",
            'message' => "A rider has been assigned to your order: {$riderName}.",
        ];
    }
}
