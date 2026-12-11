<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Support\Result;

/**
 * Deja listo el negocio abierto: catálogo, roles, configuración inicial y el usuario del dueño
 * (correo del negocio, con el celular del negocio para entrar también por celular).
 */
class SeedTenantAccessService extends BaseService
{
    public function __construct(
        private SyncTenantAccessService $syncTenantAccessService,
        private SeedTenantDefaultsService $seedTenantDefaultsService,
        private UserRepository $userRepository,
    ) {}

    public function execute(array $data): Result
    {
        $owner = $this->syncTenantAccessService->execute()->getData();
        $this->seedTenantDefaultsService->execute();

        $user = $this->userRepository->firstOrCreate(
            ['email' => mb_strtolower($data['email'])],
            [
                'name' => $data['admin_name'] ?? 'Administrador',
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'is_active' => true,
            ]
        );
        if (! $user->phone && ! empty($data['phone'])) {
            $user = $this->userRepository->update($user->id, ['phone' => $data['phone']]);
        }
        $user->syncRoles([$owner]);

        return Result::success(data: $user);
    }
}
