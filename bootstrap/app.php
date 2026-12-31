<?php

use App\Http\Middleware\CountVisit;
use App\Http\Middleware\EndOldCustomerSessions;
use App\Http\Middleware\EnsureCustomerIsSetUp;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append([SecurityHeaders::class, ThrottleRequests::class.':site']); // see RateLimits
        $middleware->web(append: [
            EndOldCustomerSessions::class,
            HandleInertiaRequests::class,
        ]);
        $middleware->alias(['customer.setup' => EnsureCustomerIsSetUp::class, 'count.visit' => CountVisit::class]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
