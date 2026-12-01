<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // Booking needs an account, and most people booking are new, so they
        // go to registration. Every other protected page goes to login.
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->routeIs('bookings.create', 'bookings.store')
            ? route('register')
            : route('login'));

        $middleware->web(prepend: [
            SecurityHeaders::class,
        ], append: [
            EnsureAccountIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Mail transport errors often contain email addresses (e.g. the SMTP
        // username or a rejected recipient). Log only the class; the full error
        // is kept for the owner in notification_logs.
        $exceptions->report(function (TransportExceptionInterface $exception): void {
            Log::warning('Mail transport failed.', ['exception' => $exception::class]);
        })->stop();
    })->create();
