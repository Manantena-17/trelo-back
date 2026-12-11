<?php

namespace App\Http\Controllers;

use App\Repositories\CommentRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function __construct(private CommentRepository $comments) {}

    private function uid(Request $r): string { return (string) $r->user()->id; }

    private function content(Request $r): string
    {
        return $r->validate(['content' => ['required', 'string', 'min:1', 'max:2000']])['content'];
    }

    public function index(Request $request, string $ticket): JsonResponse
    {
        return response()->json($this->comments->listForTicket($ticket, $this->uid($request)));
    }

    public function store(Request $request, string $ticket): JsonResponse
    {
        return response()->json($this->comments->create($ticket, $this->uid($request), $this->content($request)), 201);
    }

    public function update(Request $request, string $comment): JsonResponse
    {
        return response()->json($this->comments->update($comment, $this->uid($request), $this->content($request)));
    }

    public function destroy(Request $request, string $comment): JsonResponse
    {
        $this->comments->destroy($comment, $this->uid($request));
        return response()->json(['message' => 'Comment deleted.']);
    }
}
