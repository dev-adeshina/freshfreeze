<?php

namespace App\Domains\Communication\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerBusinessEmail extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array{type: string, title: string, message: string}  $content
     */
    public function __construct(public readonly array $content)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->content['title'])
            ->greeting("Hello {$notifiable->name},")
            ->line($this->content['message'])
            ->salutation('FRESH FREEZE');
    }
}
