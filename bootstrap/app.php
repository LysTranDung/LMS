<?php

use App\Http\Middleware\CheckCardStatus;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        // Đăng ký Alias cho Middleware
        $middleware->alias([
            'role' => CheckRole::class,
            'permission' => CheckPermission::class,
            'force.json' => ForceJsonResponse::class,
            'check.card' => CheckCardStatus::class,
        ]);
    })
    ->withExceptions(function ($exceptions) {
        //
    })->create();
