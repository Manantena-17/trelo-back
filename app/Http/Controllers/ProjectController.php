<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    // List the projects where the user is owner, admin or team member
    public function index(Request $request): JsonResponse
    {
        $userId = (string) $request->user()->id;

        $query = Project::where(function ($q) use ($userId) {
            $q->where('owner_id', $userId)
                ->orWhere('admin_ids', $userId)
                ->orWhere('team_ids', $userId);
        });

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $projects = $query->orderBy('created_at', 'desc')->get()
            ->map(fn (Project $p) => $this->format($p, $userId));

        return response()->json($projects);
    }

    public function store(ProjectRequest $request): JsonResponse
    {
        $userId = (string) $request->user()->id;

        $project = Project::create([
            ...$request->validated(),
            'status'    => $request->input('status', 'active'),
            'owner_id'  => $userId,
            'admin_ids' => [],   // the owner is admin by default (see isAdmin)
            'team_ids'  => [],
        ]);

        return response()->json($this->format($project, $userId), 201);
    }

    public function show(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        return response()->json($this->format($project, (string) $request->user()->id));
    }

    public function update(ProjectRequest $request, Project $project): JsonResponse
    {
        Gate::authorize('update', $project);

        $project->update($request->validated());

        return response()->json($this->format($project, (string) $request->user()->id));
    }

    public function destroy(Project $project): JsonResponse
    {
        Gate::authorize('delete', $project);

        $project->delete();

        return response()->json(['message' => 'Project deleted.']);
    }

    private function format(Project $project, string $userId): array
    {
        return [
            ...$project->toArray(),
            'my_role' => $project->roleFor($userId),
        ];
    }
}
