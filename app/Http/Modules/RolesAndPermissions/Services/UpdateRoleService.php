<?php

namespace App\Http\Modules\RolesAndPermissions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Auth\Support\SessionNotifier;
use App\Http\Modules\RolesAndPermissions\Repositories\PermissionRepository;
use App\Http\Modules\RolesAndPermissions\Repositories\RoleRepository;
use App\Http\Modules\RolesAndPermissions\Resources\RoleResource;
use App\Support\PermissionCatalog;
use App\Support\Result;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class UpdateRoleService extends BaseService
{
    public function __construct(
        private RoleRepository $roleRepository,
        private PermissionRepository $permissionRepository,
        private SessionNotifier $sessionNotifier,
    ) {}

    public function execute(string $id, array $data): Result
    {
        DB::beginTransaction();

        try {
            $current = $this->roleRepository->getById($id);
            if (! $current) {
                DB::rollBack();

                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            if (in_array($current->name, PermissionCatalog::PROTECTED_ROLES, true)) {
                DB::rollBack();

                return Result::failure(error: "El rol {$current->name} siempre tiene todos los permisos y no se edita");
            }

            $role = $this->roleRepository->update($id, ['name' => $data['name']]);
            $role->syncPermissions($this->permissionRepository->getByIds($data['permission_ids']));
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            DB::commit();
            $this->sessionNotifier->tenant(SessionNotifier::ROLE_UPDATED, array_unique([$current->name, $role->name]));

            return Result::success(message: self::MESSAGE_UPDATED_SUCCESS, data: (new RoleResource($role->load('permissions')))->resolve());
        } catch (\Throwable $th) {
            DB::rollBack();

            return Result::failure(error: self::MESSAGE_UPDATED_FAILURE, message: $th->getMessage());
        }
    }
}
