<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\PermissionRepository;
use App\Http\Modules\RolesAndPermissions\Repositories\RoleRepository;
use App\Http\Modules\RolesAndPermissions\Services\SyncPermissionsService;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Support\PermissionCatalog;
use App\Support\Result;

class SeedTenantAccessService extends BaseService
{
    public function __construct(
        private SyncPermissionsService $syncPermissionsService,
        private RoleRepository $roleRepository,
        private PermissionRepository $permissionRepository,
        private UserRepository $userRepository,
    ) {}

    public function execute(array $data): Result
    {
        $this->syncPermissionsService->execute(PermissionCatalog::TENANT);

        $role = $this->roleRepository->firstOrCreate(['name' => 'Administrador', 'guard_name' => 'api']);
        $role->syncPermissions($this->permissionRepository->getByGuard('api'));

        $user = $this->userRepository->firstOrCreate(
            ['email' => mb_strtolower($data['email'])],
            [
                'name' => $data['admin_name'] ?? 'Administrador',
                'password' => $data['password'],
                'is_active' => true,
            ]
        );
        $user->syncRoles([$role]);

        return Result::success(data: $user);
    }
}
