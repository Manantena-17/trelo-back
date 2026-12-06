<?php

namespace App\Notifications;

use App\Models\Project;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * NOTIFICATION : décrit le message à envoyer (contenu + canal).
 * Elle ne sait pas quand elle est déclenchée.
 */
class ProjectInvitation extends Notification
{
    public function __construct(
        private Project $project,
        private string $role,
        private User $inviter,
    ) {}

    /**
     * Canaux utilisés. Pour ajouter une notification dans l'app plus tard,
     * il suffira d'écrire ['mail', 'database'] ici.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Construit l'email. MailMessage génère le HTML automatiquement,
     * donc plus besoin de vue Blade ni de classe Mailable.
     */
    public function toMail(object $notifiable): MailMessage
    {
        // Lien du bouton : adresse du front + page du projet
        $url = rtrim(config('app.frontend_url'), '/') . '/projects/' . $this->project->id;

        // Nom complet de la personne qui invite
        $inviter = trim($this->inviter->first_name . ' ' . $this->inviter->last_name);

        return (new MailMessage)
            ->subject("You have been added to \"{$this->project->title}\"")
            ->greeting("Hello {$notifiable->first_name},")
            ->line("{$inviter} added you to the project \"{$this->project->title}\" as {$this->role}.")
            ->action('Open the project', $url)
            ->line('Log in with your account to see the tickets.');
    }
}
