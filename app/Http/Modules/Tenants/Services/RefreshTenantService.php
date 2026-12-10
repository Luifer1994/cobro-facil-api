<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Tenants\Models\Tenant;
use App\Http\Modules\Tenants\Repositories\TenantUserLoginRepository;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Support\Result;

/**
 * Pone al día un negocio que ya existe después de un despliegue: permisos nuevos del catálogo,
 * roles por defecto, configuración inicial y el índice central de accesos (celular y correo).
 */
class RefreshTenantService extends BaseService
{
    public function __construct(
        private SyncTenantAccessService $syncTenantAccessService,
        private SeedTenantDefaultsService $seedTenantDefaultsService,
        private UserRepository $userRepository,
        private TenantUserLoginRepository $tenantUserLoginRepository,
    ) {}

    public function execute(Tenant $tenant): Result
    {
        tenancy()->initialize($tenant);

        try {
            $this->syncTenantAccessService->execute();
            $this->seedTenantDefaultsService->execute();

            $tenantId = (string) $tenant->getTenantKey();
            foreach ($this->userRepository->get() as $user) {
                $this->tenantUserLoginRepository->sync($tenantId, $user->id, $user->email, $user->phone, (bool) $user->is_active);
            }

            return Result::success(message: "Negocio {$tenant->name} al día");
        } catch (\Throwable $th) {
            return Result::failure(error: "No se pudo actualizar {$tenant->name}", message: $th->getMessage());
        } finally {
            tenancy()->end();
        }
    }
}
