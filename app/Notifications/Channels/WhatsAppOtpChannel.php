<?php

namespace App\Notifications\Channels;

use App\Notifications\CustomerOtpNotification;
use App\Services\WhatsApp\WhatsAppCloudApiClient;
use Illuminate\Notifications\Notification;

class WhatsAppOtpChannel
{
    public function __construct(private WhatsAppCloudApiClient $client) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notification instanceof CustomerOtpNotification) {
            return;
        }

        $phone = $notifiable->routeNotificationFor('whatsapp') ?? $notifiable->phone ?? null;

        if (! is_string($phone) || $phone === '') {
            return;
        }

        $this->client->sendAuthenticationOtp($phone, $notification->code);
    }
}
