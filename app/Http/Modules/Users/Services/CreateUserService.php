<?php

namespace App\Http\Modules\Users\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\RoleRepository;
use App\Http\Modules\Tenants\Repositories\TenantUserEmailRepository;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Http\Modules\Users\Resources\UserResource;
use App\Support\Result;
use Illuminate\Support\Facades\DB;

class CreateUserService extends BaseService
{
    public function __construct(
        private UserRepository $userRepository,
        private RoleRepository $roleRepository,
        private TenantUserEmailRepository $tenantUserEmailRepository,
    ) {}

    public function execute(array $data): Result
    {
        DB::connection('central')->beginTransaction();
        DB::beginTransaction();

        try {
            $user = $this->userRepository->create([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'password' => $data['password'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            $role = $this->roleRepository->findOrFail($data['role_id']);
            $user->syncRoles([$role]);

            // En un negocio, el correo entra al índice central para el login. En el panel central no hace falta.
            if (tenancy()->initialized) {
                $this->tenantUserEmailRepository->sync(
                    (string) tenancy()->tenant->getTenantKey(),
                    $user->email,
                    (bool) $user->is_active
                );
            }

            DB::commit();
            DB::connection('central')->commit();

            return Result::success(
                message: self::MESSAGE_CREATED_SUCCESS,
                data: (new UserResource($user->load('roles')))->resolve()
            );
        } catch (\Throwable $th) {
            DB::rollBack();
            DB::connection('central')->rollBack();

            return Result::failure(error: self::MESSAGE_CREATED_FAILURE, message: $th->getMessage());
        }
    }
}
