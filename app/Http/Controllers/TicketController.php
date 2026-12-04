<?php

namespace App\Http\Controllers;

use App\Events\TicketAssigned;
use App\Http\Requests\TicketRequest;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TicketController extends Controller
{
    // GET /projects/{project}/tickets : tickets of a project (members only)
    public function index(Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        $tickets = Ticket::where('project_id', (string) $project->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn (Ticket $t) => $this->format($t));

        return response()->json($tickets);
    }

    // POST /projects/{project}/tickets : any member can create
    public function store(TicketRequest $request, Project $project): JsonResponse
    {
        Gate::authorize('view', $project); // member of the project

        $assignees = $this->validAssignees($project, $request->input('assignee_ids', []));

        $ticket = Ticket::create([
            ...$request->validated(),
            'status'       => $request->input('status', 'todo'),
            'project_id'   => (string) $project->id,
            'creator_id'   => (string) $request->user()->id,
            'assignee_ids' => $assignees,
        ]);
        $this->notifyNewAssignees($ticket, [], $assignees, $request->user());

        return response()->json($this->format($ticket), 201);
    }

    // GET /tickets/{ticket}
    public function show(Ticket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);

        return response()->json($this->format($ticket));
    }

    // PUT /tickets/{ticket}
    public function update(TicketRequest $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('update', $ticket);

        $project = Project::findOrFail($ticket->project_id);
        $data = $request->validated();

        // Remember the assignees BEFORE the update, to find the new ones afterwards
        $before = $ticket->assignee_ids ?? [];

        if ($request->has('assignee_ids')) {
            $data['assignee_ids'] = $this->validAssignees($project, $request->input('assignee_ids', []));
        }

        $ticket->update($data);

        // Email only the newly added assignees
        if (isset($data['assignee_ids'])) {
            $this->notifyNewAssignees($ticket, $before, $data['assignee_ids'], $request->user());
        }

        return response()->json($this->format($ticket->fresh()));
    }

    // DELETE /tickets/{ticket} : creator only
    public function destroy(Ticket $ticket): JsonResponse
    {
        Gate::authorize('delete', $ticket);

        $ticket->delete();

        return response()->json(['message' => 'Ticket deleted.']);
    }

    // Keep only ids of real members of the project, no duplicates
    private function validAssignees(Project $project, array $ids): array
    {
        $ids = array_values(array_unique(array_map('strval', $ids)));

        foreach ($ids as $id) {
            if (! $project->isMember($id)) {
                throw ValidationException::withMessages([
                    'assignee_ids' => ['Every assignee must be a member of the project.'],
                ]);
            }
        }

        return $ids;
    }

    // Ticket + assignee names, so the front does not need extra calls
    private function format(Ticket $ticket): array
    {
        $ids = $ticket->assignee_ids ?? [];
        $users = $ids ? User::whereIn('_id', $ids)->get() : collect();

        return [
            ...$ticket->toArray(),
            'assignees' => $users->map(fn ($u) => [
                'id'         => (string) $u->id,
                'first_name' => $u->first_name,
                'last_name'  => $u->last_name,
                'email'      => $u->email,
            ])->values(),
        ];
    }
    // Dispatch the event for each NEW assignee only (never for the creator himself)
    private function notifyNewAssignees(Ticket $ticket, array $before, array $after, User $assigner): void
    {
        $new = array_diff($after, $before);

        foreach (User::whereIn('_id', $new)->get() as $user) {
            if ((string) $user->id === (string) $assigner->id) {
                continue; // no mail to yourself
            }
            TicketAssigned::dispatch($ticket, $user, $assigner);
        }
    }
    // PATCH /tickets/{ticket}/status : change only the status
    public function updateStatus(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('update', $ticket);

        $data = $request->validate([
            'status' => ['required', \Illuminate\Validation\Rule::in(Ticket::STATUSES)],
        ]);

        $ticket->update($data);

        return response()->json($this->format($ticket->fresh()));
    }
}
