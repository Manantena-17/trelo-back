<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (\MongoDB\Driver\Exception\BulkWriteException $e, $request) {
            if (! $request->is('api/*')) return null;

            $msg = match (true) {
                $e->getCode() === 11000 || str_contains($e->getMessage(), 'E11000')
                => 'This value already exists (duplicate email).',
                $e->getCode() === 121 || str_contains($e->getMessage(), 'Document failed validation')
                => 'Data refused by the database validation.',
                default => 'Database error.',
            };
            return response()->json(['message' => $msg], 422);
        });
    })->create();
