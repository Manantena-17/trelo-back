<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * NOTIFICATION : le message "ticket assigné" (contenu + canal).
 */
class TicketAssignedNotification extends Notification
{
    public function __construct(
        private Ticket $ticket,
        private User $assigner,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Link to the project page where the ticket lives
        $url = rtrim(config('app.frontend_url'), '/') . '/projects/' . $this->ticket->project_id;
        $assigner = trim($this->assigner->first_name . ' ' . $this->assigner->last_name);
        $due = substr((string) $this->ticket->estimated_date, 0, 10);

        return (new MailMessage)
            ->subject("Ticket assigned: {$this->ticket->title}")
            ->greeting("Hello {$notifiable->first_name},")
            ->line("{$assigner} assigned you the ticket \"{$this->ticket->title}\".")
            ->line("Estimated date: {$due}")
            ->action('Open the project', $url);
    }
}
