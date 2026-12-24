<?php

namespace App\Domains\Communication\Listeners;

use App\Domains\Communication\Actions\SendCustomerBusinessNotification;
use App\Domains\Communication\Support\CustomerNotificationContent;
use App\Domains\Payment\Events\PaymentVerified;
use App\Domains\Payment\Models\PaymentTransaction;

class NotifyCustomerOfPaymentVerified
{
    public function __construct(
        private readonly CustomerNotificationContent $content,
        private readonly SendCustomerBusinessNotification $sendNotification,
    ) {}

    public function handle(PaymentVerified $event): void
    {
        $transaction = PaymentTransaction::query()->with(['customer', 'order'])->find($event->paymentTransactionId);

        if ($transaction?->customer === null || $transaction->order === null) {
            return;
        }

        $this->sendNotification->handle(
            $transaction->customer,
            $this->content->paymentVerified($transaction->order->order_number),
        );
    }
}
