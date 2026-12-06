<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    // GET /tickets/{ticket}/comments : any project member can read
    public function index(Ticket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);

        $comments = Comment::where('ticket_id', (string) $ticket->id)
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($this->formatMany($comments));
    }

    // POST /tickets/{ticket}/comments : any project member can write
    public function store(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);

        $data = $request->validate([
            'content' => ['required', 'string', 'min:1', 'max:2000'],
        ]);

        $comment = Comment::create([
            'ticket_id' => (string) $ticket->id,
            'author_id' => (string) $request->user()->id, // forced server side
            'content'   => $data['content'],
        ]);

        return response()->json($this->formatMany(collect([$comment]))[0], 201);
    }

    // PUT /comments/{comment} : author only
    public function update(Request $request, Comment $comment): JsonResponse
    {
        Gate::authorize('update', $comment);

        $data = $request->validate([
            'content' => ['required', 'string', 'min:1', 'max:2000'],
        ]);

        $comment->update($data);

        return response()->json($this->formatMany(collect([$comment->fresh()]))[0]);
    }

    // DELETE /comments/{comment} : author only
    public function destroy(Comment $comment): JsonResponse
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return response()->json(['message' => 'Comment deleted.']);
    }

    // Add the author info to each comment (one query for all authors)
    private function formatMany($comments): array
    {
        $ids = $comments->pluck('author_id')->unique()->values()->all();
        $users = User::whereIn('_id', $ids)->get()->keyBy(fn ($u) => (string) $u->id);

        return $comments->map(function (Comment $c) use ($users) {
            $u = $users->get((string) $c->author_id);

            return [
                ...$c->toArray(),
                'author' => $u ? [
                    'id'         => (string) $u->id,
                    'first_name' => $u->first_name,
                    'last_name'  => $u->last_name,
                ] : null,
            ];
        })->values()->all();
    }
}
