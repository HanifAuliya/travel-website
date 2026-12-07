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
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin'));

        // Deploy hook dipanggil dari GitHub Actions: tanpa token CSRF dan tetap bisa diakses saat mode perawatan.
        $middleware->validateCsrfTokens(except: ['_deploy/*']);
        $middleware->preventRequestsDuringMaintenance(except: ['_deploy/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
