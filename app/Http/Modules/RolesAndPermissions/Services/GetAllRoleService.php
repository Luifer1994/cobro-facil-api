<?php

namespace App\Http\Modules\RolesAndPermissions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\RoleRepository;
use App\Http\Modules\RolesAndPermissions\Resources\RoleResource;
use App\Support\Result;

class GetAllRoleService extends BaseService
{
    public function __construct(private RoleRepository $roleRepository) {}

    public function execute(array $data): Result
    {
        try {
            $roles = $this->roleRepository->getAll((int) ($data['limit'] ?? 10), $data['search'] ?? null);
            $roles->setCollection(
                $roles->getCollection()->map(fn ($role) => (new RoleResource($role))->resolve())
            );

            return Result::success(data: $roles, message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
