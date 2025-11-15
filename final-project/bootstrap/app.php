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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'role.data_entry' => \App\Http\Middleware\CheckDataEntryRole::class,
            'property.viewer' => \App\Http\Middleware\PropertyViewerMiddleware::class,
            'customer' => \App\Http\Middleware\EnsureCustomer::class,
            'maintenance.manager' => \App\Http\Middleware\MentenanceManagerMiddleware::class
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
