<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Comment extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'comments';

    protected $fillable = ['ticket_id', 'author_id', 'content'];

    // Is this user the author of the comment?
    public function isAuthor(string $userId): bool
    {
        return (string) $this->author_id === $userId;
    }
}
