<?php

namespace App\Http\Modules\RolesAndPermissions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\PermissionRepository;
use App\Support\Result;
use Spatie\Permission\PermissionRegistrar;

class SyncPermissionsService extends BaseService
{
    public function __construct(private PermissionRepository $permissionRepository) {}

    public function execute(array $definitions): Result
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($definitions as $definition) {
            $this->permissionRepository->updateOrCreate(
                ['name' => $definition['name'], 'guard_name' => 'api'],
                ['group' => $definition['group'], 'label' => $definition['label']]
            );
        }

        return Result::success(message: 'Permisos sincronizados');
    }
}
