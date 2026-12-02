<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    // Owner, admins and team members can see the project
    public function view(User $user, Project $project): bool
    {
        return $project->isMember((string) $user->id);
    }

    // Owner and admins can edit
    public function update(User $user, Project $project): bool
    {
        return $project->isAdmin((string) $user->id);
    }

    // ONLY the creator can delete
    public function delete(User $user, Project $project): bool
    {
        return $project->isOwner((string) $user->id);
    }
    // Only the owner manages admins
    public function manageAdmins(User $user, Project $project): bool
    {
        return $project->isOwner((string) $user->id);
    }

// Owner and admins manage team members
    public function manageTeams(User $user, Project $project): bool
    {
        return $project->isAdmin((string) $user->id);
    }
}
