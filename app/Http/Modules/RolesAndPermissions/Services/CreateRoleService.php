<?php

namespace App\Http\Modules\RolesAndPermissions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\PermissionRepository;
use App\Http\Modules\RolesAndPermissions\Repositories\RoleRepository;
use App\Http\Modules\RolesAndPermissions\Resources\RoleResource;
use App\Support\Result;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class CreateRoleService extends BaseService
{
    public function __construct(
        private RoleRepository $roleRepository,
        private PermissionRepository $permissionRepository,
    ) {}

    public function execute(array $data): Result
    {
        DB::beginTransaction();

        try {
            $role = $this->roleRepository->create([
                'name' => $data['name'],
                'guard_name' => 'api',
            ]);
            $role->syncPermissions($this->permissionRepository->getByIds($data['permission_ids']));
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            DB::commit();

            return Result::success(message: self::MESSAGE_CREATED_SUCCESS, data: (new RoleResource($role->load('permissions')))->resolve());
        } catch (\Throwable $th) {
            DB::rollBack();

            return Result::failure(error: self::MESSAGE_CREATED_FAILURE, message: $th->getMessage());
        }
    }
}
