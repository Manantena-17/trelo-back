<?php

namespace App\Listeners;

use App\Events\MemberAdded;
use App\Notifications\ProjectInvitation;
use Illuminate\Support\Facades\Log;

/**
 * LISTENER : réagit à l'event MemberAdded.
 * Laravel le relie tout seul à l'event grâce au type de $event dans handle().
 */
class SendProjectInvitation
{
    public function handle(MemberAdded $event): void
    {
        try {
            // notify() vient du trait Notifiable du modèle User
            $event->user->notify(new ProjectInvitation(
                $event->project,
                $event->role,
                $event->inviter,
            ));
        } catch (\Throwable $e) {
            // Un échec d'email ne doit jamais bloquer l'ajout du membre :
            // on note l'erreur dans storage/logs/laravel.log et on continue.
            Log::warning('ProjectInvitation failed: ' . $e->getMessage());
        }
    }
}
