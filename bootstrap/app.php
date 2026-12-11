<?php

use App\Exceptions\Handler;
use App\Http\Middleware\CompressJsonResponse;
use App\Http\Middleware\InitializeTenancyByHeader;
use App\Http\Middleware\SetActiveRouteMiddleware;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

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
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'tenancy.header' => InitializeTenancyByHeader::class,
            'route.active' => SetActiveRouteMiddleware::class,
        ]);

        // El JSON del API sale comprimido (gzip) si el cliente lo acepta: la primera descarga del celular pesa mucho menos.
        $middleware->api(append: [CompressJsonResponse::class]);

        // auth:api tiene prioridad sobre el resto y, si corre primero, busca el usuario
        // en la base central. El negocio tiene que abrirse antes.
        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            InitializeTenancyByHeader::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->withSingletons([
        ExceptionHandler::class => Handler::class,
    ])
    ->create();
