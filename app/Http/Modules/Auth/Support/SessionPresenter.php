<?php

namespace App\Http\Modules\Auth\Support;

use App\Http\Modules\Users\Models\User;

class SessionPresenter
{
    public function user(User $user): array
    {
        $user->loadMissing('roles');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'roles' => base64_encode($user->roles->pluck('name')->values()->toJson()),
            'permissions' => base64_encode($user->getAllPermissions()->pluck('name')->unique()->values()->toJson()),
            'tenant_id' => tenancy()->initialized ? tenancy()->tenant->getTenantKey() : null,
        ];
    }

    public function tenant(): ?array
    {
        if (! tenancy()->initialized || ! tenancy()->tenant) {
            return null;
        }

        return tenancy()->tenant->toLimitedArray();
    }
}
