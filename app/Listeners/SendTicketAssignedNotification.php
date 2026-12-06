<?php

namespace App\Listeners;

use App\Events\TicketAssigned;
use App\Notifications\TicketAssignedNotification;
use Illuminate\Support\Facades\Log;

/**
 * LISTENER : quand un ticket est assigné, envoie la notification.
 */
class SendTicketAssignedNotification
{
    public function handle(TicketAssigned $event): void
    {
        try {
            $event->assignee->notify(new TicketAssignedNotification($event->ticket, $event->assigner));
        } catch (\Throwable $e) {
            // A mail failure must never block the assignment
            Log::warning('TicketAssigned mail failed: ' . $e->getMessage());
        }
    }
}
