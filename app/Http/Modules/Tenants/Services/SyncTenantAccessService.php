<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\PermissionRepository;
use App\Http\Modules\RolesAndPermissions\Repositories\RoleRepository;
use App\Http\Modules\RolesAndPermissions\Services\SyncPermissionsService;
use App\Support\PermissionCatalog;
use App\Support\Result;
use Spatie\Permission\PermissionRegistrar;

/**
 * Catálogo y roles por defecto en la base del negocio abierto. Se puede correr las veces que sea:
 * el dueño recibe todo; un rol que ya existía solo recibe los permisos nuevos que su lista incluye,
 * para no pisar lo que el negocio ajustó.
 */
class SyncTenantAccessService extends BaseService
{
    public function __construct(
        private SyncPermissionsService $syncPermissionsService,
        private RoleRepository $roleRepository,
        private PermissionRepository $permissionRepository,
    ) {}

    public function execute(): Result
    {
        $created = $this->syncPermissionsService->execute(PermissionCatalog::TENANT)->getData()['created'];

        $owner = $this->roleRepository->firstOrCreate(['name' => PermissionCatalog::TENANT_OWNER_ROLE, 'guard_name' => 'api']);
        $owner->syncPermissions($this->permissionRepository->getByGuard('api'));

        foreach (PermissionCatalog::TENANT_ROLES as $name => $permissions) {
            $role = $this->roleRepository->firstOrCreate(['name' => $name, 'guard_name' => 'api']);

            if ($role->wasRecentlyCreated) {
                $role->syncPermissions($this->permissionRepository->getByNames($permissions));

                continue;
            }

            $new = array_values(array_intersect($permissions, $created));
            if ($new !== []) {
                $role->givePermissionTo($this->permissionRepository->getByNames($new));
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return Result::success(message: 'Accesos del negocio listos', data: $owner);
    }
}
