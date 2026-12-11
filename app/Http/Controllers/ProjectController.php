<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRequest;
use App\Repositories\ProjectRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function __construct(private ProjectRepository $projects) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', 'in:active,inactive,archived']]);
        return response()->json($this->projects->listForUser((string) $request->user()->id, $request->query('status')));
    }

    public function store(ProjectRequest $request): JsonResponse
    {
        return response()->json($this->projects->create((string) $request->user()->id, $request->validated()), 201);
    }

    public function show(Request $request, string $project): JsonResponse
    {
        return response()->json($this->projects->show($project, (string) $request->user()->id));
    }

    public function update(ProjectRequest $request, string $project): JsonResponse
    {
        return response()->json($this->projects->update($project, (string) $request->user()->id, $request->validated()));
    }

    public function destroy(Request $request, string $project): JsonResponse
    {
        $this->projects->destroy($project, (string) $request->user()->id);
        return response()->json(['message' => 'Project deleted.']);
    }
}
