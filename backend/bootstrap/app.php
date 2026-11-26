<?php

use App\Core\Http\Middleware\CheckPermission;
use App\Core\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'permission' => CheckPermission::class,
        ]);

        $middleware->api(append: [SecurityHeaders::class]);

        // Autenticacion por token Bearer (Sanctum personal access tokens): el SPA guarda el token
        // y lo envia en el header Authorization. NO se usa statefulApi() porque eso activaria
        // sesiones por cookie y validacion CSRF en cada POST, y el login responderia 419.
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
