<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(private string $link) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reset your password')
            ->greeting("Hello {$notifiable->first_name},")
            ->line('Click the button below to choose a new password. The link is valid for 1 hour.')
            ->action('Reset password', $this->link)
            ->line('If you did not ask for this, ignore this email.');
    }
}
