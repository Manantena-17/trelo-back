<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * EVENT : "un membre vient d'être ajouté". Données seulement.
 */
class MemberAdded
{
    use Dispatchable;

    public function __construct(
        public string $projectId,
        public string $projectTitle,
        public User $user,      // personne ajoutée (destinataire)
        public string $role,    // 'admin' ou 'member'
        public User $inviter,   // personne qui ajoute
    ) {}
}
