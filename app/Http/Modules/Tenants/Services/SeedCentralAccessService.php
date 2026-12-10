<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\PermissionRepository;
use App\Http\Modules\RolesAndPermissions\Repositories\RoleRepository;
use App\Http\Modules\RolesAndPermissions\Services\SyncPermissionsService;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Support\PermissionCatalog;
use App\Support\Result;

class SeedCentralAccessService extends BaseService
{
    public function __construct(
        private SyncPermissionsService $syncPermissionsService,
        private RoleRepository $roleRepository,
        private PermissionRepository $permissionRepository,
        private UserRepository $userRepository,
    ) {}

    public function execute(array $data = []): Result
    {
        $this->syncPermissionsService->execute(PermissionCatalog::CENTRAL);

        $role = $this->roleRepository->firstOrCreate(['name' => PermissionCatalog::CENTRAL_OWNER_ROLE, 'guard_name' => 'api']);
        $role->syncPermissions($this->permissionRepository->getByGuard('api'));

        $email = mb_strtolower($data['email'] ?? env('SEED_CENTRAL_EMAIL', 'admin@cobrofacil.test'));
        $user = $this->userRepository->firstOrCreate(
            ['email' => $email],
            [
                'name' => $data['name'] ?? env('SEED_CENTRAL_NAME', 'Admin central'),
                'password' => $data['password'] ?? env('SEED_CENTRAL_PASSWORD', 'password'),
                'is_active' => true,
            ]
        );
        $user->syncRoles([$role]);

        return Result::success(message: 'Acceso central listo', data: ['email' => $user->email]);
    }
}
