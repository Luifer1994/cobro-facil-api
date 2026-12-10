<?php

namespace App\Http\Modules\Auth\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Auth\Requests\LoginRequest;
use App\Http\Modules\Auth\Requests\ValidateEmailForLoginRequest;
use App\Http\Modules\Auth\Services\LoginService;
use App\Http\Modules\Auth\Services\LogoutService;
use App\Http\Modules\Auth\Services\RefreshTokenService;
use App\Http\Modules\Auth\Services\ValidateEmailForLoginService;
use Illuminate\Http\JsonResponse;

class AuthController extends BaseController
{
    public function __construct(
        protected ValidateEmailForLoginService $validateEmailForLoginService,
        protected LoginService $loginService,
        protected RefreshTokenService $refreshTokenService,
        protected LogoutService $logoutService,
    ) {}

    public function validateEmail(ValidateEmailForLoginRequest $request): JsonResponse
    {
        return $this->response($this->validateEmailForLoginService->execute($request->validated()));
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
