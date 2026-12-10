<?php

namespace App\Http\Modules\Auth\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Tenants\Repositories\TenantUserEmailRepository;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Support\Result;

class ValidateEmailForLoginService extends BaseService
{
    public function __construct(
        private TenantUserEmailRepository $tenantUserEmailRepository,
        private UserRepository $userRepository,
    ) {}

    public function execute(array $data): Result
    {
        $rows = $this->tenantUserEmailRepository->activeByEmail($data['email']);
        $central = $this->userRepository->getByEmail($data['email']);
        // Todo usuario activo de la base central es del equipo de la plataforma: entra al panel central.
        $isAdmin = (bool) ($central && $central->is_active);

        $tenants = $rows->map(fn ($row) => $row->tenant?->toLimitedArray())->filter()->values();

        if ($tenants->isEmpty() && ! $isAdmin) {
            return Result::failure(error: 'El correo electrónico no existe', code: 404);
        }

        return Result::success(data: [
            'tenants' => $tenants,
            'is_admin' => $isAdmin,
        ]);
    }
}
