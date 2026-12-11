<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketRequest;
use App\Repositories\TicketRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function __construct(private TicketRepository $tickets) {}

    private function uid(Request $r): string { return (string) $r->user()->id; }

    public function index(Request $request, string $project): JsonResponse
    {
        return response()->json($this->tickets->listForProject($project, $this->uid($request)));
    }

    public function store(TicketRequest $request, string $project): JsonResponse
    {
        return response()->json($this->tickets->create($project, $this->uid($request), $request->validated()), 201);
    }

    public function show(Request $request, string $ticket): JsonResponse
    {
        return response()->json($this->tickets->get($ticket, $this->uid($request)));
    }

    public function update(TicketRequest $request, string $ticket): JsonResponse
    {
        return response()->json($this->tickets->update($ticket, $this->uid($request), $request->validated()));
    }

    public function updateStatus(Request $request, string $ticket): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['todo', 'in_progress', 'in_review', 'done'])]]);
        return response()->json($this->tickets->changeStatus($ticket, $this->uid($request), $data['status']));
    }

    public function destroy(Request $request, string $ticket): JsonResponse
    {
        $this->tickets->destroy($ticket, $this->uid($request));
        return response()->json(['message' => 'Ticket deleted.']);
    }

    public function mine(Request $request): JsonResponse
    {
        return response()->json($this->tickets->mine($this->uid($request)));
    }
}
