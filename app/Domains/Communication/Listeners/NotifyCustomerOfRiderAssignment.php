<?php

namespace App\Domains\Communication\Listeners;

use App\Domains\Communication\Actions\SendCustomerBusinessNotification;
use App\Domains\Communication\Support\CustomerNotificationContent;
use App\Domains\Delivery\Events\RiderAssigned;
use App\Domains\Delivery\Models\DeliveryAssignment;

class NotifyCustomerOfRiderAssignment
{
    public function __construct(
        private readonly CustomerNotificationContent $content,
        private readonly SendCustomerBusinessNotification $sendNotification,
    ) {}

    public function handle(RiderAssigned $event): void
    {
        $assignment = DeliveryAssignment::query()->with(['order.customer', 'rider'])->find($event->deliveryAssignmentId);

        if ($assignment?->order?->customer === null || $assignment->rider === null) {
            return;
        }

        $this->sendNotification->handle(
            $assignment->order->customer,
            $this->content->riderAssigned($assignment->order->order_number, $assignment->rider->name),
        );
    }
}
