<?php

namespace App\Listeners;

use App\Events\MemberAdded;
use App\Notifications\ProjectInvitation;
use Illuminate\Support\Facades\Log;

/**
 * LISTENER : réagit à MemberAdded en envoyant la notification.
 */
class SendProjectInvitation
{
    public function handle(MemberAdded $event): void
    {
        try {
            $event->user->notify(new ProjectInvitation(
                $event->projectId,
                $event->projectTitle,
                $event->role,
                $event->inviter,
            ));
        } catch (\Throwable $e) {
            // un échec d'email ne bloque jamais l'ajout du membre
            Log::warning('ProjectInvitation failed: ' . $e->getMessage());
        }
    }
}
