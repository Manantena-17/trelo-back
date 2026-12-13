<?php

namespace App\Http\Controllers;

use App\Repositories\DashboardRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private DashboardRepository $dash) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->dash->all((string) $request->user()->id));
    }

    public function project(Request $request, string $project): JsonResponse
    {
        return response()->json($this->dash->project($project, (string) $request->user()->id));
    }

    public function search(Request $request): JsonResponse
    {
        $q = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']])['q'];
        return response()->json($this->dash->search((string) $request->user()->id, $q));
    }
}
