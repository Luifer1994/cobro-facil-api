<?php

namespace App\Http\Modules\RolesAndPermissions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\PermissionRepository;
use App\Support\PermissionCatalog;
use App\Support\Result;

class ListPermissionsGroupedService extends BaseService
{
    public function __construct(private PermissionRepository $permissionRepository) {}

    public function execute(): Result
    {
        try {
            $grouped = $this->permissionRepository->allOrdered()
                ->groupBy('group')
                ->map(fn ($permissions, $group) => [
                    'group' => $group,
                    'label' => PermissionCatalog::GROUP_LABELS[$group] ?? $group,
                    'permissions' => $permissions->map(fn ($permission) => [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'label' => $permission->label,
                    ])->values(),
                ])
                ->values();

            return Result::success(data: $grouped, message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
