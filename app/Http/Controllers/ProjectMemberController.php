<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProjectMemberController extends Controller
{
    public function index(Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        return response()->json($this->members($project));
    }

    public function addAdmin(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('manageAdmins', $project);

        $user = $this->findUser($request, $project);
        $id = (string) $user->id;

        // One role per user: promote from team to admin
        $project->pull('team_ids', $id);
        $project->push('admin_ids', $id, true);

        return response()->json($this->members($project->fresh()), 201);
    }

    public function removeAdmin(Project $project, string $userId): JsonResponse
    {
        Gate::authorize('manageAdmins', $project);

        $project->pull('admin_ids', $userId);

        return response()->json($this->members($project->fresh()));
    }

    public function addTeam(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('manageTeams', $project);

        $user = $this->findUser($request, $project);
        $id = (string) $user->id;

        if (in_array($id, $project->admin_ids ?? [], true)) {
            throw ValidationException::withMessages([
                'email' => ['This user is already an admin of the project.'],
            ]);
        }

        $project->push('team_ids', $id, true);

        return response()->json($this->members($project->fresh()), 201);
    }

    public function removeTeam(Project $project, string $userId): JsonResponse
    {
        Gate::authorize('manageTeams', $project);

        $project->pull('team_ids', $userId);

        return response()->json($this->members($project->fresh()));
    }

    private function findUser(Request $request, Project $project): User
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['No account found with this email.'],
            ]);
        }

        if ($project->isOwner((string) $user->id)) {
            throw ValidationException::withMessages([
                'email' => ['This user is the owner of the project.'],
            ]);
        }

        return $user;
    }

    private function members(Project $project): array
    {
        $adminIds = $project->admin_ids ?? [];
        $teamIds  = $project->team_ids ?? [];
        $ownerId  = (string) $project->owner_id;

        $ids = array_values(array_unique([$ownerId, ...$adminIds, ...$teamIds]));
        $users = User::whereIn('_id', $ids)->get()->keyBy(fn ($u) => (string) $u->id);

        $build = function (string $id, string $role) use ($users) {
            $u = $users->get($id);
            if (! $u) return null;

            return [
                'id'         => $id,
                'first_name' => $u->first_name,
                'last_name'  => $u->last_name,
                'email'      => $u->email,
                'role'       => $role,
            ];
        };

        return array_values(array_filter([
            $build($ownerId, 'owner'),
            ...array_map(fn ($id) => $build($id, 'admin'), $adminIds),
            ...array_map(fn ($id) => $build($id, 'team'), $teamIds),
        ]));
    }
}
