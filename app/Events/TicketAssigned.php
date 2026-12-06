<?php

namespace App\Events;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * EVENT : "ce ticket vient d'être assigné à cet utilisateur".
 * Données seulement, il ne sait pas qu'un email existe.
 */
class TicketAssigned
{
    use Dispatchable;

    public function __construct(
        public Ticket $ticket,
        public User $assignee,   // destinataire du mail
        public User $assigner,   // la personne qui assigne
    ) {}
}
