<?php

namespace App\Http\Modules\RolesAndPermissions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\RoleRepository;
use App\Http\Modules\RolesAndPermissions\Resources\RoleResource;
use App\Support\Result;

class GetByIdRoleService extends BaseService
{
    public function __construct(private RoleRepository $roleRepository) {}

    public function execute(string $id): Result
    {
        try {
            $role = $this->roleRepository->getById($id);
            if (! $role) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: (new RoleResource($role))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
