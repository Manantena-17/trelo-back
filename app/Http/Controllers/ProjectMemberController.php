<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Models\User;
use App\Repositories\ProjectRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectMemberController extends Controller
{
    public function __construct(private ProjectRepository $projects) {}

    public function index(Request $request, string $project): JsonResponse
    {
        return response()->json($this->projects->members($project, (string) $request->user()->id));
    }

    public function addAdmin(Request $request, string $project): JsonResponse
    {
        return $this->add($request, $project, 'admin');
    }

    public function addMember(Request $request, string $project): JsonResponse
    {
        return $this->add($request, $project, 'member');
    }

    public function removeAdmin(Request $request, string $project, string $userId): JsonResponse
    {
        return $this->remove($request, $project, $userId, 'admin');
    }

    public function removeMember(Request $request, string $project, string $userId): JsonResponse
    {
        return $this->remove($request, $project, $userId, 'member');
    }

    private function add(Request $request, string $project, string $role): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $data['email'])->first();
        if (! $user) throw new ApiException('No account found with this email.', 422);

        $actor = (string) $request->user()->id;
        $this->projects->addMember($project, $actor, (string) $user->id, $role);

        $title = $this->projects->show($project, $actor)['title'];
        \App\Events\MemberAdded::dispatch($project, $title, $user, $role, $request->user());

        return response()->json($this->projects->members($project, $actor), 201);
    }

    private function remove(Request $request, string $project, string $userId, string $role): JsonResponse
    {
        $actor = (string) $request->user()->id;
        $this->projects->removeMember($project, $actor, $userId, $role);

        return response()->json($this->projects->members($project, $actor));
    }
}
