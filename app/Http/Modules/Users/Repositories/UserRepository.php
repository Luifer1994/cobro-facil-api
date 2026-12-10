<?php

namespace App\Http\Modules\Users\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Users\Models\User;
use App\Support\LoginIdentifier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UserRepository extends BaseRepository
{
    public function __construct(protected User $userModel)
    {
        parent::__construct($userModel);
    }

    public function getByEmail(string $email): ?User
    {
        return $this->userModel->newQuery()->where('email', mb_strtolower($email))->first();
    }

    /** Por celular o correo, el mismo campo del login. */
    public function getByLogin(string $login): ?User
    {
        [$column, $value] = LoginIdentifier::parse($login);

        return $this->userModel->newQuery()->where($column, $value)->first();
    }

    public function getAll(int $limit, ?string $search, ?int $roleId = null, ?bool $active = null): LengthAwarePaginator
    {
        return $this->userModel->newQuery()
            ->with($this->relations())
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%")
                        ->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%')
                        ->orWhere('document_number', 'like', "%{$search}%");
                });
            })
            ->when($roleId, fn ($query) => $query->whereHas('roles', fn ($roles) => $roles->where('id', $roleId)))
            ->when($active !== null, fn ($query) => $query->where('is_active', $active))
            ->orderBy('name')
            ->paginate($limit);
    }

    public function getById(string $id): ?User
    {
        return $this->userModel->newQuery()->with($this->relations())->where('id', $id)->first();
    }

    public function syncRoutes(User $user, array $routeIds): void
    {
        $user->routes()->sync($routeIds);
    }

    /**
     * Cuentas activas que tienen un permiso y trabajan en esa ruta (todas con `routes-all-access`). Para avisos:
     * los negocios tienen pocas cuentas, así que se revisa el permiso en PHP (roles y permisos directos).
     *
     * @return Collection<int, User>
     */
    public function getActiveWithPermissionOnRoute(string $permission, string $routeId): Collection
    {
        return $this->userModel->newQuery()
            ->where('is_active', true)
            ->with('routes:id')
            ->get()
            ->filter(fn (User $user): bool => $user->can($permission)
                && ($user->can('routes-all-access') || $user->routes->contains('id', $routeId)))
            ->values();
    }

    /** Las rutas solo existen en la base de un negocio. */
    private function relations(): array
    {
        return tenancy()->initialized ? ['roles:id,name', 'routes:id,name,color'] : ['roles:id,name'];
    }
}
