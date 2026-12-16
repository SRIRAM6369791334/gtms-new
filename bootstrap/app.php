<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo(fn (\Illuminate\Http\Request $request) =>
            \App\Http\Controllers\AuthController::landingUrl($request)
        );
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
        // Files sent in chunks (gtms-large-upload.js) arrive as normal uploaded files
        $middleware->appendToGroup('web', \App\Http\Middleware\MergeChunkedUploads::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
