<?php

namespace App\Domains\Communication\Listeners;

use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Support\Facades\Log;

class LogNotificationFailure
{
    public function handle(NotificationFailed $event): void
    {
        Log::error('Notification delivery failed.', [
            'notifiable_type' => $event->notifiable::class,
            'notifiable_id' => $event->notifiable->getKey(),
            'notification_id' => $event->notification->id ?? null,
            'notification_type' => $event->notification::class,
            'channel' => $event->channel,
            'exception' => $event->data['exception'] ?? null,
        ]);
    }
}
