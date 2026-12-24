<?php

namespace App\Domains\Communication\Notifications;

use Illuminate\Notifications\Notification;

class CustomerBusinessNotification extends Notification
{
    /**
     * @param  array{type: string, title: string, message: string}  $content
     */
    public function __construct(public readonly array $content) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{type: string, title: string, message: string}
     */
    public function toArray(object $notifiable): array
    {
        return $this->content;
    }
}
