<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\RolesAndPermissions\Repositories\PermissionRepository;
use App\Http\Modules\RolesAndPermissions\Repositories\RoleRepository;
use App\Http\Modules\Tenants\Repositories\TenantUserLoginRepository;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Support\AuditTrail;
use App\Support\PermissionCatalog;
use App\Support\Result;
use Illuminate\Support\Facades\Hash;

/**
 * El dueño de la plataforma (root, config app.root: ROOT_EMAIL, ROOT_NAME, ROOT_PASSWORD).
 *
 * - Sin negocio abierto: lo crea en la plataforma con el rol root (todo lo de la plataforma).
 * - Con un negocio abierto: lo crea en ese negocio con el rol root (todo lo del negocio, protegido), con la misma
 *   contraseña de la plataforma, y lo anota en el índice de login: al escribir su correo elige plataforma o negocio.
 * Siempre oculto (users.is_hidden): no sale en listados, conteos, avisos ni en la bitácora del negocio, nadie lo ve ni
 * lo edita, y el rol root no se puede asignar. Si en un negocio ya hay alguien con ese correo, no lo toca.
 * `password`: la de ROOT_PASSWORD si se da; en un negocio, si no, la de la plataforma (`hash`).
 */
class SeedRootAccessService extends BaseService
{
    public function __construct(
        private RoleRepository $roleRepository,
        private PermissionRepository $permissionRepository,
        private UserRepository $userRepository,
        private TenantUserLoginRepository $tenantUserLoginRepository,
    ) {}

    public function execute(array $data = []): Result
    {
        try {
            $email = mb_strtolower((string) ($data['email'] ?? config('app.root.email')));
            if ($email === '') {
                return Result::success(message: 'Sin ROOT_EMAIL: no hay usuario root.', data: ['created' => false]);
            }
            $name = $data['name'] ?? config('app.root.name') ?: 'Root';
            $password = $data['password'] ?? config('app.root.password');
            $inTenant = tenancy()->initialized;

            return AuditTrail::muted(function () use ($email, $name, $password, $inTenant, $data) {
                $existing = $this->userRepository->getByEmail($email);
                if ($inTenant && $existing && ! $existing->is_hidden) {
                    return Result::success(message: "En este negocio ya hay un usuario con {$email}: no se toca.", data: ['created' => false]);
                }
                $secret = $password ?: ($data['hash'] ?? null) ?: $existing?->getAuthPassword();
                if (! $secret) {
                    return Result::failure(error: 'Falta ROOT_PASSWORD para crear el usuario root.', code: 422);
                }
                // Si la contraseña es la misma, se deja el hash que tiene (no se reescribe en cada sincronización).
                if ($existing && $password && Hash::check($password, $existing->getAuthPassword())) {
                    $secret = $existing->getAuthPassword();
                }

                $role = $this->roleRepository->firstOrCreate(['name' => PermissionCatalog::ROOT_ROLE, 'guard_name' => 'api']);
                $role->syncPermissions($this->permissionRepository->getByGuard('api'));
                $user = $this->userRepository->upsertHidden($email, $name, $secret);
                $user->syncRoles([$role]);

                if ($inTenant) {
                    $this->tenantUserLoginRepository->sync((string) tenancy()->tenant->getTenantKey(), $user->id, $user->email, null, true);
                }

                return Result::success(message: $inTenant ? 'Root en el negocio.' : 'Root en la plataforma.', data: ['created' => true, 'hash' => $user->getAuthPassword()]);
            });
        } catch (\Throwable $th) {
            return Result::failure(error: 'No se pudo preparar el usuario root.', message: $th->getMessage());
        }
    }
}
