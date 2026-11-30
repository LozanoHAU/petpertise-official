<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Signed-out visitors to /staff/* go to the staff login, everyone else to the owner login.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('staff', 'staff/*') ? route('staff.login') : route('login')
        );

        // Already signed in and opened a guest-only page: send them to the right home.
        $middleware->redirectUsersTo(
            fn (Request $request) => $request->is('staff', 'staff/*') ? route('staff.dashboard') : route('user.home')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
