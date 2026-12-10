<?php

namespace App\Http\Modules\Users\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\RoleRepository;
use App\Http\Modules\Tenants\Repositories\TenantUserEmailRepository;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Http\Modules\Users\Resources\UserResource;
use App\Support\Result;
use Illuminate\Support\Facades\DB;

class UpdateUserService extends BaseService
{
    public function __construct(
        private UserRepository $userRepository,
        private RoleRepository $roleRepository,
        private TenantUserEmailRepository $tenantUserEmailRepository,
    ) {}

    public function execute(string $id, array $data): Result
    {
        DB::connection('central')->beginTransaction();
        DB::beginTransaction();

        try {
            $current = $this->userRepository->getById($id);
            if (! $current) {
                DB::rollBack();
                DB::connection('central')->rollBack();

                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $current->is_active;
            if (! $isActive && auth()->id() === $current->id) {
                DB::rollBack();
                DB::connection('central')->rollBack();

                return Result::failure(error: 'No puedes desactivar tu propio usuario');
            }

            $currentRoleId = $current->roles->first()?->id;
            if (auth()->id() === $current->id && (int) $data['role_id'] !== (int) $currentRoleId) {
                DB::rollBack();
                DB::connection('central')->rollBack();

                return Result::failure(error: 'No puedes cambiar tu propio rol: pídeselo a otro administrador');
            }

            $payload = [
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'is_active' => $isActive,
            ];
            if (! empty($data['password'])) {
                $payload['password'] = $data['password'];
            }

            $user = $this->userRepository->update($id, $payload);
            $role = $this->roleRepository->findOrFail($data['role_id']);
            $user->syncRoles([$role]);

            if (tenancy()->initialized) {
                $this->tenantUserEmailRepository->sync(
                    (string) tenancy()->tenant->getTenantKey(),
                    $user->email,
                    (bool) $user->is_active,
                    $current->email
                );
            }

            DB::commit();
            DB::connection('central')->commit();

            return Result::success(
                message: self::MESSAGE_UPDATED_SUCCESS,
                data: (new UserResource($user->load('roles')))->resolve()
            );
        } catch (\Throwable $th) {
            DB::rollBack();
            DB::connection('central')->rollBack();

            return Result::failure(error: self::MESSAGE_UPDATED_FAILURE, message: $th->getMessage());
        }
    }
}
