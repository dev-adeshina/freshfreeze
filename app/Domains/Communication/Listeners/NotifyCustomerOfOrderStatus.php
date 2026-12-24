<?php

namespace App\Domains\Communication\Listeners;

use App\Domains\Communication\Actions\SendCustomerBusinessNotification;
use App\Domains\Communication\Support\CustomerNotificationContent;
use App\Domains\Order\Events\OrderStatusChanged;
use App\Domains\Order\Models\Order;

class NotifyCustomerOfOrderStatus
{
    public function __construct(
        private readonly CustomerNotificationContent $content,
        private readonly SendCustomerBusinessNotification $sendNotification,
    ) {}

    public function handle(OrderStatusChanged $event): void
    {
        $order = Order::query()->with('customer')->find($event->orderId);

        if ($order?->customer === null) {
            return;
        }

        $this->sendNotification->handle(
            $order->customer,
            $this->content->orderStatus($order->order_number, $event->toStatus),
        );
    }
}
