<?php

namespace App\Http\Modules\RolesAndPermissions\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // super-admin siempre tiene todos los permisos (lo resincroniza el seeder): no se edita.
            'is_protected' => $this->name === 'super-admin',
            'permissions' => $this->permissions->map(fn ($permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
                'group' => $permission->group,
                'label' => $permission->label,
            ])->values(),
        ];
    }
}
