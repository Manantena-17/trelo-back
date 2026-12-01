<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Project extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'projects';

    protected $fillable = [
        'title',
        'description',
        'status',
        'owner_id',
        'admin_ids',
        'team_ids',
        'github_repo',
    ];

    protected $attributes = [
        'status'    => 'active',
        'admin_ids' => [],
        'team_ids'  => [],
    ];

    public const STATUSES = ['active', 'inactive', 'archived'];

    public function isOwner(string $userId): bool
    {
        return (string) $this->owner_id === $userId;
    }

    public function isAdmin(string $userId): bool
    {
        return $this->isOwner($userId) || in_array($userId, $this->admin_ids ?? [], true);
    }

    public function isMember(string $userId): bool
    {
        return $this->isAdmin($userId) || in_array($userId, $this->team_ids ?? [], true);
    }

    public function roleFor(string $userId): ?string
    {
        if ($this->isOwner($userId)) return 'owner';
        if ($this->isAdmin($userId)) return 'admin';
        if ($this->isMember($userId)) return 'team';
        return null;
    }
}
