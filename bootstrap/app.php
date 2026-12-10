<?php

use App\Exceptions\Handler;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            $loadApiRoutes = function (string $dir) use (&$loadApiRoutes) {
                foreach (glob($dir.'/*.php') ?: [] as $routeFile) {
                    Route::prefix('api')->middleware('api')->group($routeFile);
                }
                foreach (glob($dir.'/*', GLOB_ONLYDIR) ?: [] as $subDir) {
                    $loadApiRoutes($subDir);
                }
            };

            $loadApiRoutes(__DIR__.'/../routes/api');
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'tenancy.header' => \App\Http\Middleware\InitializeTenancyByHeader::class,
        ]);

        // auth:api tiene prioridad sobre el resto y, si corre primero, busca el usuario
        // en la base central. El negocio tiene que abrirse antes.
        $middleware->prependToPriorityList(
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            \App\Http\Middleware\InitializeTenancyByHeader::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->withSingletons([
        \Illuminate\Contracts\Debug\ExceptionHandler::class => Handler::class,
    ])
    ->create();
