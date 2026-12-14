<?php

namespace App\Http\Controllers;

use App\Events\TicketAssigned;
use App\Http\Requests\TicketRequest;
use App\Models\User;
use App\Repositories\TicketRepository;
use App\Support\Mongo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function __construct(private TicketRepository $tickets) {}

    private function uid(Request $r): string { return (string) $r->user()->id; }
// Email every NEW assignee of the ticket (ids come from the validated request)
    private function notifyNew(array $ticket, array $assigneeIds, array $beforeIds, User $by): void
    {
        \Log::info('notifyNew', ['ids' => $assigneeIds, 'before' => $beforeIds, 'by' => (string) $by->id]);
        $newIds = array_values(array_diff(array_map('strval', $assigneeIds), $beforeIds));
        if (! $newIds) return;

        // read emails straight from MongoDB (no reliance on User::find with ObjectId)
        $oids = array_map(fn ($i) => Mongo::oid($i), $newIds);
        $emails = [];
        foreach (Mongo::col('users')->find(['_id' => ['$in' => $oids]], ['projection' => ['email' => 1]]) as $u) {
            $emails[] = $u['email'];
        }

        foreach (User::whereIn('email', $emails)->get() as $user) {
            // never email the person who made the assignment
            if ((string) $user->id === (string) $by->id) continue;

            TicketAssigned::dispatch(
                $ticket['title'],
                $ticket['project_id'],
                substr((string) $ticket['estimated_date'], 0, 10),
                $user,
                $by,
            );
        }
    }

    public function index(Request $request, string $project): JsonResponse
    {
        return response()->json($this->tickets->listForProject($project, $this->uid($request)));
    }

    public function store(TicketRequest $request, string $project): JsonResponse
    {
        $data = $request->validated();
        $t = $this->tickets->create($project, $this->uid($request), $data);
        $this->notifyNew($t, $data['assignee_ids'] ?? [], [], $request->user());

        return response()->json($t, 201);
    }
    public function show(Request $request, string $ticket): JsonResponse
    {
        return response()->json($this->tickets->get($ticket, $this->uid($request)));
    }


    public function update(TicketRequest $request, string $ticket): JsonResponse
    {
        $data = $request->validated();
        $before = array_column($this->tickets->get($ticket, $this->uid($request))['assignees'], 'id');
        $t = $this->tickets->update($ticket, $this->uid($request), $data);
        $this->notifyNew($t, $data['assignee_ids'] ?? $before, $before, $request->user());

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
