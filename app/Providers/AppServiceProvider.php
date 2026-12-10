<?php

namespace App\Providers;

use App\Http\Modules\Push\Contracts\PushGatewayInterface;
use App\Http\Modules\Push\Factories\PushGatewayFactory;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Notificaciones nativas: Firebase con credenciales en el .env; si no, apagadas.
        $this->app->singleton(PushGatewayInterface::class, fn () => PushGatewayFactory::make());
    }

    public function boot(): void
    {
        Response::macro('apiJson', function (?string $message = '', $data = null, int $statusCode = 200) {
            $success = $statusCode >= 200 && $statusCode < 300;

            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $data,
            ], $statusCode);
        });

        require base_path('routes/channels.php');

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('login-lookup', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });
    }
}
