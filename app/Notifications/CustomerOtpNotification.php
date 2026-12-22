<?php

namespace App\Notifications;

use App\Notifications\Channels\WhatsAppOtpChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CustomerOtpNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public string $code) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, class-string>
     */
    public function via(object $notifiable): array
    {
        $channels = [WhatsAppOtpChannel::class];

        if (config('services.whatsapp.log_audit_notification', true)) {
            $channels[] = 'database';
        }

        return $channels;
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
