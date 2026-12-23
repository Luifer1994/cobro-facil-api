<?php

namespace App\Http\Modules\Auth\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Auth\Support\SessionPresenter;
use App\Support\Result;
use Tymon\JWTAuth\JWTGuard;

/**
 * Renueva la sesión con el token vigente o ya vencido (hasta `jwt.refresh_ttl` desde que entró). Un token cerrado, de un
 * usuario desactivado o de otro negocio no se renueva: con el token vencido el negocio llega por X-Tenant-ID, así que se
 * compara con el que quedó firmado en el token.
 */
class RefreshTokenService extends BaseService
{
    public function __construct(private SessionPresenter $sessionPresenter) {}

    public function execute(): Result
    {
        try {
            /** @var JWTGuard $guard */
            $guard = auth('api');
            $token = $guard->refresh();
            $guard->setToken($token);
            $tenantId = tenancy()->initialized ? tenancy()->tenant->getTenantKey() : null;
            if ($guard->payload()->get('tenant_id') !== $tenantId) {
                $guard->logout();

                return Result::failure(error: 'No se pudo renovar la sesión', code: 401);
            }
            $user = $guard->user();
            if (! $user?->is_active) {
                $guard->logout();

                return Result::failure(error: 'Tu usuario está desactivado.', code: 401);
            }

            return Result::success(message: 'Sesión renovada', data: [
                'token' => $token,
                'user' => $this->sessionPresenter->user($user),
                'tenant' => $this->sessionPresenter->tenant(),
            ]);
        } catch (\Throwable) {
            return Result::failure(error: 'No se pudo renovar la sesión', code: 401);
        }
    }
}
