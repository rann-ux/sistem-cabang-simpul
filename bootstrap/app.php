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
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: ['*']);
        $middleware->alias([
            'keycloak' => \App\Http\Middleware\KeycloakAuth::class,
            'role' => \App\Http\Middleware\CheckRole::class,
            'simpul.role' => \App\Http\Middleware\CheckSimpulRole::class,
            'm7.service' => \App\Http\Middleware\VerifyM7ServiceToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();