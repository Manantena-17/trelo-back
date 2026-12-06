<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Ticket extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'tickets';

    protected $fillable = [
        'project_id',
        'title',
        'description',
        'status',
        'estimated_date',
        'creator_id',
        'assignee_ids',
    ];

    protected $attributes = [
        'status'       => 'todo',
        'assignee_ids' => [],
    ];

    public const STATUSES = ['todo', 'in_progress', 'in_review', 'done'];

    // Is this user the creator of the ticket?
    public function isCreator(string $userId): bool
    {
        return (string) $this->creator_id === $userId;
    }
}
