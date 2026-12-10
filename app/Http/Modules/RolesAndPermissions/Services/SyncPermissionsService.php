<?php

namespace App\Http\Modules\RolesAndPermissions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\PermissionRepository;
use App\Support\Result;
use Spatie\Permission\PermissionRegistrar;

/** Crea o actualiza el catálogo en la base abierta. `data.created`: los permisos que no existían. */
class SyncPermissionsService extends BaseService
{
    public function __construct(private PermissionRepository $permissionRepository) {}

    public function execute(array $definitions): Result
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $existing = $this->permissionRepository->namesByGuard('api');
        $created = [];

        foreach ($definitions as $definition) {
            $this->permissionRepository->updateOrCreate(
                ['name' => $definition['name'], 'guard_name' => 'api'],
                ['group' => $definition['group'], 'label' => $definition['label']]
            );
            if (! in_array($definition['name'], $existing, true)) {
                $created[] = $definition['name'];
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return Result::success(message: 'Permisos sincronizados', data: ['created' => $created]);
    }
}
