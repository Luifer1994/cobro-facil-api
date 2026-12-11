<?php

namespace App\Http\Modules\Users\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\RoleRepository;
use App\Http\Modules\Tenants\Repositories\TenantUserLoginRepository;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Http\Modules\Users\Resources\UserResource;
use App\Support\AuditTrail;
use App\Support\Result;
use Illuminate\Support\Facades\DB;

class CreateUserService extends BaseService
{
    public function __construct(
        private UserRepository $userRepository,
        private RoleRepository $roleRepository,
        private TenantUserLoginRepository $tenantUserLoginRepository,
    ) {}

    public function execute(array $data): Result
    {
        DB::connection('central')->beginTransaction();
        DB::beginTransaction();

        try {
            $user = $this->userRepository->create([
                ...$this->payload($data),
                'password' => $data['password'],
            ]);

            $role = $this->roleRepository->findAssignableOrFail($data['role_id']);
            $user->syncRoles([$role]);

            // En un negocio, el celular y el correo entran al índice central para el login.
            if (tenancy()->initialized) {
                $this->userRepository->syncRoutes($user, $data['route_ids'] ?? []);
                AuditTrail::record(['category' => 'users', 'action' => 'user.access_changed', 'summary' => "le dio acceso a {$user->name}", 'detail' => 'Rol '.$role->name.' · rutas: '.($user->routes()->pluck('name')->sort()->implode(', ') ?: 'ninguna')], $user);
                $this->tenantUserLoginRepository->sync(
                    (string) tenancy()->tenant->getTenantKey(),
                    $user->id,
                    $user->email,
                    $user->phone,
                    (bool) $user->is_active
                );
            }

            DB::commit();
            DB::connection('central')->commit();

            return Result::success(
                message: self::MESSAGE_CREATED_SUCCESS,
                data: (new UserResource($this->userRepository->getById($user->id)))->resolve()
            );
        } catch (\Throwable $th) {
            DB::rollBack();
            DB::connection('central')->rollBack();

            return Result::failure(error: self::MESSAGE_CREATED_FAILURE, message: $th->getMessage());
        }
    }

    private function payload(array $data): array
    {
        $payload = [
            'name' => trim($data['name']),
            'email' => ! empty($data['email']) ? mb_strtolower($data['email']) : null,
            'phone' => $data['phone'] ?? null,
            'document_number' => $data['document_number'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        if (! tenancy()->initialized) {
            return $payload;
        }

        return [
            ...$payload,
            'loan_limit' => $data['loan_limit'] ?? null,
            'can_change_interest' => (bool) ($data['can_change_interest'] ?? false),
            'require_payment_photo' => (bool) ($data['require_payment_photo'] ?? false),
        ];
    }
}
