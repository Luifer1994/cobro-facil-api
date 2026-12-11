<?php

namespace App\Http\Modules\RolesAndPermissions\Resources;

use App\Support\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // El dueño (super-admin o Administrador del negocio) siempre tiene todo: lo resincroniza el seeder y no se edita.
            'is_protected' => in_array($this->name, PermissionCatalog::PROTECTED_ROLES, true),
            'permissions' => $this->permissions->map(fn ($permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
                'group' => $permission->group,
                'label' => $permission->label,
            ])->values(),
        ];
    }
}
