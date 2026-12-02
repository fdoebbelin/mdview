<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Called by Git servers and cron services, authenticated by secret
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Guests hitting a private repository: ask them to log in instead of a bare 403
        $toLogin = function (Throwable $e, Request $request) {
            if ($request->user() === null && ! $request->expectsJson()) {
                return redirect()->guest(route('login'));
            }
        };
        $exceptions->render(fn (AuthorizationException $e, Request $request) => $toLogin($e, $request));
        $exceptions->render(fn (AccessDeniedHttpException $e, Request $request) => $toLogin($e, $request));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'webhooks/*') || $request->expectsJson(),
        );
    })->create();
