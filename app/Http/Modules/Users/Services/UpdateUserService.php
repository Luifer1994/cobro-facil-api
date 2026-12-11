<?php

namespace App\Http\Modules\Users\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Auth\Support\SessionNotifier;
use App\Http\Modules\RolesAndPermissions\Repositories\RoleRepository;
use App\Http\Modules\Tenants\Repositories\TenantUserLoginRepository;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Http\Modules\Users\Resources\UserResource;
use App\Support\AuditTrail;
use App\Support\Result;
use Illuminate\Support\Facades\DB;

class UpdateUserService extends BaseService
{
    public function __construct(
        private UserRepository $userRepository,
        private RoleRepository $roleRepository,
        private TenantUserLoginRepository $tenantUserLoginRepository,
        private SessionNotifier $sessionNotifier,
    ) {}

    public function execute(string $id, array $data): Result
    {
        DB::connection('central')->beginTransaction();
        DB::beginTransaction();

        try {
            $current = $this->userRepository->getById($id);
            if (! $current) {
                return $this->fail(Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404));
            }

            $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $current->is_active;
            $isSelf = auth()->id() === $current->id;
            if (! $isActive && $isSelf) {
                return $this->fail(Result::failure(error: 'No puedes desactivar tu propio usuario'));
            }
            if ($isSelf && (int) $data['role_id'] !== (int) $current->roles->first()?->id) {
                return $this->fail(Result::failure(error: 'No puedes cambiar tu propio rol: pídeselo a otro administrador'));
            }

            $payload = $this->payload($data, $isActive);
            if (! empty($data['password'])) {
                $payload['password'] = $data['password'];
            }

            $roleBefore = $current->roles->first()?->name;
            $routesBefore = tenancy()->initialized ? $current->routes()->pluck('name')->sort()->values()->all() : [];
            $user = $this->userRepository->update($id, $payload);
            $role = $this->roleRepository->findAssignableOrFail($data['role_id']);
            $user->syncRoles([$role]);

            if (tenancy()->initialized) {
                $this->userRepository->syncRoutes($user, $data['route_ids'] ?? []);
                $this->auditAccess($user, $roleBefore, $role->name, $routesBefore, $user->routes()->pluck('name')->sort()->values()->all());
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
            $this->sessionNotifier->user($user->id, $user->is_active ? SessionNotifier::USER_UPDATED : SessionNotifier::USER_DISABLED);

            return Result::success(
                message: self::MESSAGE_UPDATED_SUCCESS,
                data: (new UserResource($this->userRepository->getById($user->id)))->resolve()
            );
        } catch (\Throwable $th) {
            return $this->fail(Result::failure(error: self::MESSAGE_UPDATED_FAILURE, message: $th->getMessage()));
        }
    }

    private function fail(Result $result): Result
    {
        DB::rollBack();
        DB::connection('central')->rollBack();

        return $result;
    }

    private function payload(array $data, bool $isActive): array
    {
        $payload = [
            'name' => trim($data['name']),
            'email' => ! empty($data['email']) ? mb_strtolower($data['email']) : null,
            'phone' => $data['phone'] ?? null,
            'document_number' => $data['document_number'] ?? null,
            'is_active' => $isActive,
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

    /** Bitácora: el rol y las rutas que puede cobrar (no son campos del usuario). */
    private function auditAccess($user, ?string $roleBefore, string $roleAfter, array $routesBefore, array $routesAfter): void
    {
        $changes = [];
        if ($roleBefore !== $roleAfter) {
            $changes['role'] = ['label' => 'Rol', 'from' => $roleBefore ?? '—', 'to' => $roleAfter];
        }
        if ($routesBefore !== $routesAfter) {
            $changes['routes'] = ['label' => 'Rutas', 'from' => implode(', ', $routesBefore) ?: 'ninguna', 'to' => implode(', ', $routesAfter) ?: 'ninguna'];
        }
        if ($changes) {
            AuditTrail::record(['category' => 'users', 'action' => 'user.access_changed', 'summary' => "cambió el acceso de {$user->name}", 'detail' => AuditTrail::describe($changes), 'changes' => $changes], $user);
        }
    }
}
