<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Cuatro roles: super-admin (central), Administrador (el dueño: todo), Supervisor y Cobrador.
 * Une el viejo "Dueño" con el "Administrador" que había aparte (sus usuarios pasan al Administrador) y deja Supervisor y
 * Cobrador exactamente con los permisos del catálogo (antes se les podían haber sumado de más, p. ej. usuarios al cobrador).
 */
return new class extends Migration
{
    private const GUARD = 'api';

    public function up(): void
    {
        foreach (PermissionCatalog::TENANT as $permission) {
            Permission::query()->firstOrCreate(['name' => $permission['name'], 'guard_name' => self::GUARD]);
        }

        $pivot = config('permission.table_names.model_has_roles', 'model_has_roles');
        $legacy = Role::query()->where('name', PermissionCatalog::LEGACY_OWNER_ROLE)->where('guard_name', self::GUARD)->first();
        $admin = Role::query()->where('name', PermissionCatalog::TENANT_OWNER_ROLE)->where('guard_name', self::GUARD)->first();

        if ($legacy && $admin) {
            // Los del "Administrador" viejo pasan al rol del dueño (sin repetir a quien ya lo tenía).
            $already = DB::table($pivot)->where('role_id', $legacy->id)->pluck('model_id')->all();
            DB::table($pivot)->where('role_id', $admin->id)->whereNotIn('model_id', $already)->update(['role_id' => $legacy->id]);
            DB::table($pivot)->where('role_id', $admin->id)->delete();
            $admin->delete();
        }
        if ($legacy) {
            $legacy->update(['name' => PermissionCatalog::TENANT_OWNER_ROLE]);
        }

        $owner = Role::query()->firstOrCreate(['name' => PermissionCatalog::TENANT_OWNER_ROLE, 'guard_name' => self::GUARD]);
        $owner->syncPermissions(Permission::query()->where('guard_name', self::GUARD)->get());

        foreach (PermissionCatalog::TENANT_ROLES as $name => $permissions) {
            Role::query()->firstOrCreate(['name' => $name, 'guard_name' => self::GUARD])->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // No hay vuelta atrás: los permisos de más se quitaron a propósito.
    }
};
