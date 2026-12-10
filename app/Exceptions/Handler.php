<?php

namespace App\Exceptions;

use App\Facades\Response;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Stancl\Tenancy\Contracts\TenantCouldNotBeIdentifiedException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontFlash = ['current_password', 'password', 'password_confirmation'];

    public function register(): void
    {
        $this->renderable(function (Throwable $e, $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            if ($e instanceof HttpResponseException) {
                return $e->getResponse();
            }

            if ($e instanceof ThrottleRequestsException) {
                return Response::apiJson(
                    message: 'Demasiados intentos seguidos. Espera un momento e inténtalo de nuevo.',
                    statusCode: 429
                )->withHeaders($e->getHeaders());
            }

            if ($e instanceof BusinessRuleException) {
                return Response::apiJson(message: $e->getMessage(), statusCode: 422);
            }

            return $this->toEnvelope($request, $e);
        });
    }

    private function toEnvelope($request, Throwable $exception)
    {
        if ($exception instanceof RouteNotFoundException || $exception instanceof AuthenticationException) {
            return Response::apiJson(message: 'Error de autenticación', statusCode: 401);
        }

        if ($exception instanceof UnauthorizedException || $exception instanceof AuthorizationException) {
            return Response::apiJson(message: 'Error de autorización, no tiene permisos', statusCode: 403);
        }

        if ($exception instanceof NotFoundHttpException) {
            return Response::apiJson(message: 'No se pudo encontrar la ruta: '.$request->path(), statusCode: 404);
        }

        if ($exception instanceof TenantCouldNotBeIdentifiedException) {
            return Response::apiJson(message: 'No se pudo identificar el negocio.', statusCode: 400);
        }

        if ($exception instanceof ValidationException) {
            return Response::apiJson(message: $exception->getMessage(), data: $exception->errors(), statusCode: 422);
        }

        if ($exception instanceof QueryException) {
            return Response::apiJson(
                message: 'Error en la base de datos'.(config('app.env') !== 'production' ? ': '.$exception->getMessage() : ''),
                statusCode: 500
            );
        }

        return Response::apiJson(
            message: 'Error en el sistema'.(config('app.env') !== 'production' ? ': '.$exception->getMessage() : ''),
            statusCode: 500
        );
    }
}
