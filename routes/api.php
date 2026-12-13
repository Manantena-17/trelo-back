<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    try {
        DB::connection('mongodb')->getMongoClient()
            ->selectDatabase(config('database.connections.mongodb.database'))
            ->command(['ping' => 1]);

        return response()->json([
            'status'   => 'ok',
            'database' => config('database.connections.mongodb.database'),
            'message'  => 'MongoDB connected',
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status'  => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
//  pour le pa ord
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
//api pour le projet

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('projects', ProjectController::class);
    Route::get('/projects/{project}/members', [ProjectMemberController::class, 'index']);
    Route::post('/projects/{project}/admins', [ProjectMemberController::class, 'addAdmin']);
    Route::delete('/projects/{project}/admins/{userId}', [ProjectMemberController::class, 'removeAdmin']);
    Route::post('/projects/{project}/teams', [ProjectMemberController::class, 'addTeam']);
    Route::delete('/projects/{project}/teams/{userId}', [ProjectMemberController::class, 'removeTeam']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    //pour le ticket
    Route::get('/projects/{project}/tickets', [TicketController::class, 'index']);
    Route::post('/projects/{project}/tickets', [TicketController::class, 'store']);
    Route::get('/tickets/{ticket}', [TicketController::class, 'show']);
    Route::put('/tickets/{ticket}', [TicketController::class, 'update']);
    Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy']);
    //
    Route::patch('/tickets/{ticket}/status', [TicketController::class, 'updateStatus']);
    //
    Route::get('/tickets/{ticket}/comments', [CommentController::class, 'index']);
    Route::post('/tickets/{ticket}/comments', [CommentController::class, 'store']);
    Route::put('/comments/{comment}', [CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);
    Route::apiResource('projects', ProjectController::class);

    Route::get('/projects/{project}/members', [ProjectMemberController::class, 'index']);
    Route::post('/projects/{project}/admins', [ProjectMemberController::class, 'addAdmin']);
    Route::delete('/projects/{project}/admins/{userId}', [ProjectMemberController::class, 'removeAdmin']);
    Route::post('/projects/{project}/teams', [ProjectMemberController::class, 'addMember']);
    Route::delete('/projects/{project}/teams/{userId}', [ProjectMemberController::class, 'removeMember']);

    Route::get('/my-tickets', [TicketController::class, 'mine']);
    Route::get('/projects/{project}/tickets', [TicketController::class, 'index']);
    Route::post('/projects/{project}/tickets', [TicketController::class, 'store']);
    Route::get('/tickets/{ticket}', [TicketController::class, 'show']);
    Route::put('/tickets/{ticket}', [TicketController::class, 'update']);
    Route::patch('/tickets/{ticket}/status', [TicketController::class, 'updateStatus']);
    Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy']);

    Route::get('/tickets/{ticket}/comments', [CommentController::class, 'index']);
    Route::post('/tickets/{ticket}/comments', [CommentController::class, 'store']);
    Route::put('/comments/{comment}', [CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/projects/{project}/dashboard', [DashboardController::class, 'project']);
    Route::get('/search', [DashboardController::class, 'search']);
});
