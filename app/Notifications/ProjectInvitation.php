<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * NOTIFICATION : le contenu du message et le canal.
 */
class ProjectInvitation extends Notification
{
    public function __construct(
        private string $projectId,
        private string $projectTitle,
        private string $role,
        private User $inviter,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = rtrim(config('app.frontend_url'), '/') . '/projects/' . $this->projectId;
        $inviter = trim($this->inviter->first_name . ' ' . $this->inviter->last_name);

        return (new MailMessage)
            ->subject("You have been added to \"{$this->projectTitle}\"")
            ->greeting("Hello {$notifiable->first_name},")
            ->line("{$inviter} added you to the project \"{$this->projectTitle}\" as {$this->role}.")
            ->action('Open the project', $url)
            ->line('Log in with your account to see the tickets.');
    }
}
