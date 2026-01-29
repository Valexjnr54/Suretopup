<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'verify-token-user' => \App\Http\Middleware\VerifyTokenUser::class,
            // Alias for inactivity logout middleware
            'logout.inactive' => \App\Http\Middleware\LogoutIfInactive::class,
        ]);
        
        // Append inactivity logout middleware to the API middleware group so it runs on every API request.
        $middleware->api([
            \App\Http\Middleware\LogoutIfInactive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
