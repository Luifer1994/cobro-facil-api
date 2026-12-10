<?php

namespace App\Http\Modules\Auth\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Auth\Requests\LoginRequest;
use App\Http\Modules\Auth\Requests\ValidateLoginRequest;
use App\Http\Modules\Auth\Services\LoginService;
use App\Http\Modules\Auth\Services\LogoutService;
use App\Http\Modules\Auth\Services\RefreshTokenService;
use App\Http\Modules\Auth\Services\ValidateLoginService;
use Illuminate\Http\JsonResponse;

class AuthController extends BaseController
{
    public function __construct(
        protected ValidateLoginService $validateLoginService,
        protected LoginService $loginService,
        protected RefreshTokenService $refreshTokenService,
        protected LogoutService $logoutService,
    ) {}

    public function validateLogin(ValidateLoginRequest $request): JsonResponse
    {
        return $this->response($this->validateLoginService->execute($request->validated()));
    }

    public function login(LoginRequest $request): JsonResponse
    {
        return $this->inTenant(
            $request->validated('tenant_id'),
            fn () => $this->loginService->execute($request->validated())
        );
    }

    public function refresh(): JsonResponse
    {
        return $this->response($this->refreshTokenService->execute());
    }

    public function logout(): JsonResponse
    {
        return $this->response($this->logoutService->execute());
    }
}
