<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class TicketAssigned
{
    use Dispatchable;

    public function __construct(
        public string $title,
        public string $projectId,
        public string $dueDate,   // YYYY-MM-DD
        public User $assignee,
        public User $assigner,
    ) {}
}
