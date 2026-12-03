<?php

namespace App\Events;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * EVENT : annonce un fait, "un membre vient d'être ajouté".
 * Il ne contient que des données. Il ne sait pas qu'un email existe.
 */
class MemberAdded
{
    // Dispatchable permet d'écrire MemberAdded::dispatch(...)
    use Dispatchable;

    public function __construct(
        public Project $project,  // le projet concerné
        public User $user,        // la personne ajoutée (destinataire du mail)
        public string $role,      // 'admin' ou 'team'
        public User $inviter,     // la personne qui a fait l'ajout
    ) {}
}
