<?php

use App\Http\Middleware\EnsureDoctorIsVerified;
use App\Http\Middleware\EnsureUserHasRole;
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
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'doctor.verified' => EnsureDoctorIsVerified::class,
        ]);

        // Guests hitting any protected page go to the one unified login.
        $middleware->redirectGuestsTo(fn () => route('login'));
        // Signed-in users opening login/register go to their own dashboard.
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->dashboardUrl());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
