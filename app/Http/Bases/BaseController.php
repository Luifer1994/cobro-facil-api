<?php

namespace App\Http\Bases;

use App\Facades\Response;
use App\Http\Controllers\Controller;
use App\Http\Modules\Tenants\Repositories\TenantRepository;
use App\Support\Result;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class BaseController extends Controller
{
    protected function response(Result $result): JsonResponse
    {
        $code = $result->getCode();

        if ($result->isSuccess()) {
            return Response::apiJson(
                message: $result->getMessage(),
                data: $result->getData(),
                statusCode: $code ?? JsonResponse::HTTP_OK
            );
        }

        return Response::apiJson(
            message: $this->failureMessage($result),
            data: $result->getData(),
            statusCode: $code ?? JsonResponse::HTTP_BAD_REQUEST
        );
    }

    /**
     * En un error inesperado (400 o 5xx) `message` es el detalle técnico: queda en el registro del servidor y, fuera de
     * desarrollo, la persona ve el `error` que escribió el service.
     */
    private function failureMessage(Result $result): ?string
    {
        $code = $result->getCode() ?? JsonResponse::HTTP_BAD_REQUEST;
        $unexpected = $result->getMessage() !== null && ($code === JsonResponse::HTTP_BAD_REQUEST || $code >= 500);
        if (! $unexpected) {
            return $result->getMessage() ?? $result->getError();
        }
        Log::error("{$result->getError()} {$result->getMessage()}", ['method' => request()->method(), 'path' => request()->path(), 'user_id' => auth()->id()]);

        return config('app.debug') ? $result->getMessage() : $result->getError();
    }

    /**
     * Abre el negocio solo para este caso de uso y siempre lo cierra.
     * El login no puede depender del middleware: todavía no hay token, el negocio viene en el cuerpo.
     *
     * @param  callable(): Result  $callback
     */
    protected function inTenant(?string $tenantId, callable $callback): JsonResponse
    {
        $started = false;

        try {
            if ($tenantId) {
                $tenant = app(TenantRepository::class)->find($tenantId);
                if (! $tenant) {
                    return $this->response(Result::failure(error: 'Negocio no encontrado', code: 404));
                }
                tenancy()->initialize($tenant);
                $started = true;
            }

            return $this->response($callback());
        } catch (\Throwable $th) {
            return $this->response(Result::failure(
                error: 'No se pudo completar la operación',
                message: config('app.debug') ? $th->getMessage() : null
            ));
        } finally {
            if ($started && (tenancy()->initialized ?? false)) {
                tenancy()->end();
            }
        }
    }
}
