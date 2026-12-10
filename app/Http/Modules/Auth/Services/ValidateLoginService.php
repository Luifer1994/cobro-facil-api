<?php

namespace App\Http\Modules\Auth\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Tenants\Repositories\TenantUserLoginRepository;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Support\Result;

/** Primer paso del login: a qué negocios entra ese celular o correo, y si es del equipo de la plataforma. */
class ValidateLoginService extends BaseService
{
    public function __construct(
        private TenantUserLoginRepository $tenantUserLoginRepository,
        private UserRepository $userRepository,
    ) {}

    public function execute(array $data): Result
    {
        $rows = $this->tenantUserLoginRepository->activeByLogin($data['login']);
        $central = $this->userRepository->getByLogin($data['login']);
        // Todo usuario activo de la base central es del equipo de la plataforma: entra al panel central.
        $isAdmin = (bool) ($central && $central->is_active);

        $tenants = $rows->map(fn ($row) => $row->tenant?->toLimitedArray())->filter()->unique('id')->values();

        if ($tenants->isEmpty() && ! $isAdmin) {
            return Result::failure(error: 'No encontramos un usuario con ese celular o correo', code: 404);
        }

        return Result::success(data: [
            'tenants' => $tenants,
            'is_admin' => $isAdmin,
        ]);
    }
}
