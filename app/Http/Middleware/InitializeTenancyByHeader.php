<?php

namespace App\Http\Middleware;

use App\Facades\Response;
use App\Http\Modules\Tenants\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * El tenant del JWT manda. Si hay sesión, se ignora X-Tenant-ID:
 * un token de un negocio no puede apuntar la conexión a otro.
 * Sin token (login todavía no existe) se acepta el header.
 * Al terminar SIEMPRE se cierra la tenancy, para no dejar la caché de Spatie contaminada.
 */
class InitializeTenancyByHeader
{
    public function handle(Request $request, Closure $next): HttpResponse
    {
        $tenantId = null;

        if ($request->bearerToken()) {
            try {
                $payload = JWTAuth::setToken($request->bearerToken())->getPayload();
                $tenantId = $payload->get('tenant_id');
            } catch (\Throwable) {
                $tenantId = null;
            }
        }

        if (! $tenantId) {
            $tenantId = $request->header('X-Tenant-ID') ?: $request->query('tenant_id');
        }

        $tenantPath = str_starts_with($request->path(), 'api/tenant');

        if ($tenantId && Str::isUuid((string) $tenantId)) {
            $tenant = Tenant::query()->find($tenantId);

            if ($tenant) {
                tenancy()->initialize($tenant);
                try {
                    return $next($request);
                } finally {
                    if (tenancy()->initialized ?? false) {
                        tenancy()->end();
                    }
                }
            }
        }

        if ($tenantPath) {
            return Response::apiJson(message: 'No se pudo identificar el negocio.', statusCode: 400);
        }

        return $next($request);
    }
}
