<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketAssignedNotification extends Notification
{
    public function __construct(
        private string $title,
        private string $projectId,
        private string $dueDate,
        private User $assigner,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = rtrim(config('app.frontend_url'), '/') . '/projects/' . $this->projectId;
        $by = trim($this->assigner->first_name . ' ' . $this->assigner->last_name);

        return (new MailMessage)
            ->subject("Ticket assigned: {$this->title}")
            ->greeting("Hello {$notifiable->first_name},")
            ->line("{$by} assigned you the ticket \"{$this->title}\".")
            ->line("Estimated date: {$this->dueDate}")
            ->action('Open the project', $url);
    }
}
