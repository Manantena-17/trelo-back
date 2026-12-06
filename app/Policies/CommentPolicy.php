<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    // ONLY the author can edit
    public function update(User $user, Comment $comment): bool
    {
        return $comment->isAuthor((string) $user->id);
    }

    // ONLY the author can delete
    public function delete(User $user, Comment $comment): bool
    {
        return $comment->isAuthor((string) $user->id);
    }
}
