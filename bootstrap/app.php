<?php

use App\Http\Middleware\EnsureOwnPassword;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Responses\LoginResponse;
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
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'own-password' => EnsureOwnPassword::class,
        ]);

        // Logged-in visitors to the login page go to their own home: the admin or the client portal.
        $middleware->redirectUsersTo(fn (Request $request): string => LoginResponse::homeFor($request->user()));

        // Paystack calls this address directly, so it cannot carry a CSRF token; it is checked by signature instead.
        $middleware->validateCsrfTokens(except: ['paystack/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
