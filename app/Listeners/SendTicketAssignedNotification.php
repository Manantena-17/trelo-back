<?php

namespace App\Listeners;

use App\Events\TicketAssigned;
use App\Notifications\TicketAssignedNotification;
use Illuminate\Support\Facades\Log;

class SendTicketAssignedNotification
{
    public function handle(TicketAssigned $event): void
    {
        try {
            $event->assignee->notify(new TicketAssignedNotification(
                $event->title,
                $event->projectId,
                $event->dueDate,
                $event->assigner,
            ));
        } catch (\Throwable $e) {
            Log::warning('TicketAssigned mail failed: ' . $e->getMessage());
        }
    }
}
