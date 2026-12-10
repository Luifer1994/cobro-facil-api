<?php

namespace App\Http\Modules\Auth\Support;

use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\Users\Models\User;

class SessionPresenter
{
    public function __construct(private CollectionRouteRepository $collectionRouteRepository) {}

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
            // Las rutas entre las que puede cambiar (X-Route-ID). Solo existen dentro de un negocio.
            'routes' => tenancy()->initialized ? $this->collectionRouteRepository->getForUser($user)->map(fn ($route) => [
                'id' => $route->id,
                'name' => $route->name,
                'color' => $route->color,
            ])->values()->all() : [],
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
