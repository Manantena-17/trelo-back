<?php

namespace App\Http\Controllers;

use App\Events\TicketAssigned;
use App\Http\Requests\TicketRequest;
use App\Models\User;
use App\Repositories\TicketRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function __construct(private TicketRepository $tickets) {}

    private function uid(Request $r): string { return (string) $r->user()->id; }

    // Email only the NEW assignees, never the person who assigns
    private function notifyNew(array $ticket, array $beforeIds, User $by): void
    {
        \Log::info('notifyNew', ['assignees' => array_column($ticket['assignees'], 'email'), 'before' => $beforeIds, 'by' => (string) $by->id]);
        foreach ($ticket['assignees'] as $a) {
            if (in_array($a['id'], $beforeIds, true) || $a['id'] === (string) $by->id) continue;

            $user = User::where('email', $a['email'])->first();
            if ($user) {
                TicketAssigned::dispatch(
                    $ticket['title'],
                    $ticket['project_id'],
                    substr((string) $ticket['estimated_date'], 0, 10),
                    $user,
                    $by,
                );
            }
        }
    }

    public function index(Request $request, string $project): JsonResponse
    {
        return response()->json($this->tickets->listForProject($project, $this->uid($request)));
    }

    public function store(TicketRequest $request, string $project): JsonResponse
    {
        $t = $this->tickets->create($project, $this->uid($request), $request->validated());
        $this->notifyNew($t, [], $request->user());

        return response()->json($t, 201);
    }

    public function show(Request $request, string $ticket): JsonResponse
    {
        return response()->json($this->tickets->get($ticket, $this->uid($request)));
    }

    public function update(TicketRequest $request, string $ticket): JsonResponse
    {
        // assignees BEFORE the update, to find the new ones afterwards
        $before = array_column($this->tickets->get($ticket, $this->uid($request))['assignees'], 'id');
        $t = $this->tickets->update($ticket, $this->uid($request), $request->validated());
        $this->notifyNew($t, $before, $request->user());

        return response()->json($t);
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
