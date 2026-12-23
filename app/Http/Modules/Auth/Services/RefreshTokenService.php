<?php

namespace App\Http\Modules\Auth\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Auth\Support\SessionPresenter;
use App\Support\Result;
use Tymon\JWTAuth\JWTGuard;

class RefreshTokenService extends BaseService
{
    public function __construct(private SessionPresenter $sessionPresenter) {}

    public function execute(): Result
    {
        try {
            /** @var JWTGuard $guard */
            $guard = auth();
            $token = $guard->refresh();
            $guard->setToken($token);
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
