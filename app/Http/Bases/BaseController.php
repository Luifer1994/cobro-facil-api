<?php

namespace App\Http\Bases;

use App\Facades\Response;
use App\Http\Controllers\Controller;
use App\Http\Modules\Tenants\Repositories\TenantRepository;
use App\Support\Result;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
            message: $result->getMessage() ?? $result->getError(),
            data: $result->getData(),
            statusCode: $code ?? JsonResponse::HTTP_BAD_REQUEST
        );
    }

    /** Entrega un archivo privado. `data` del Result es la ruta absoluta; si falla, el sobre JSON de siempre. */
    protected function file(Result $result): BinaryFileResponse|JsonResponse
    {
        if (! $result->isSuccess()) {
            return $this->response($result);
        }

        return response()->file($result->getData(), ['Cache-Control' => 'private, max-age=86400']);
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
