<?php

namespace App\Domains\Communication\Actions;

use App\Domains\Communication\Notifications\CustomerBusinessEmail;
use App\Domains\Communication\Notifications\CustomerBusinessNotification;
use App\Models\User;

class SendCustomerBusinessNotification
{
    /**
     * @param  array{type: string, title: string, message: string}  $content
     */
    public function handle(User $customer, array $content): void
    {
        $customer->notify(new CustomerBusinessNotification($content));

        if (is_string($customer->email) && $customer->email !== '') {
            $customer->notify(new CustomerBusinessEmail($content));
        }
    }
}
