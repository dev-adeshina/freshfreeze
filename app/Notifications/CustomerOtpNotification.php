<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CustomerOtpNotification extends Notification
{
    use Queueable;

    /**
     * Get the notification's delivery channels.
     *
     * The database channel is a provider-agnostic stand-in until the WhatsApp
     * delivery provider is selected. The OTP value is never persisted here.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * The one-time code is deliberately omitted so authentication secrets are
     * never written to logs or the notifications table.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'channel' => 'whatsapp_otp',
            'phone' => $notifiable->phone,
            'message' => 'A FRESH FREEZE sign-in verification code was requested.',
        ];
    }
}
