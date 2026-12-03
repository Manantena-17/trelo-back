<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    // Any member of the project can see its tickets
    public function view(User $user, Ticket $ticket): bool
    {
        return $this->isMember($user, $ticket);
    }

    // Any member can edit (change status, assign...)
    public function update(User $user, Ticket $ticket): bool
    {
        return $this->isMember($user, $ticket);
    }

    // ONLY the creator can delete
    public function delete(User $user, Ticket $ticket): bool
    {
        return $ticket->isCreator((string) $user->id);
    }

    private function isMember(User $user, Ticket $ticket): bool
    {
        $project = Project::find($ticket->project_id);

        return $project && $project->isMember((string) $user->id);
    }
}
