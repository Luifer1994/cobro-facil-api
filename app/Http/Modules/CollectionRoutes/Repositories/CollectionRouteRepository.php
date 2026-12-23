<?php

namespace App\Http\Modules\CollectionRoutes\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use App\Http\Modules\Users\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CollectionRouteRepository extends BaseRepository
{
    public function __construct(protected CollectionRoute $collectionRoute)
    {
        parent::__construct($collectionRoute);
    }

    public function getAll(int $limit, ?string $search, ?bool $active = null): LengthAwarePaginator
    {
        return $this->collectionRoute->newQuery()
            ->with('users:id,name')
            ->when($search, fn ($query) => $query->where('name', 'ilike', "%{$search}%"))
            ->when($active !== null, fn ($query) => $query->where('is_active', $active))
            ->orderBy('name')
            ->paginate($limit);
    }

    public function getById(string $id): ?CollectionRoute
    {
        return $this->collectionRoute->newQuery()->with('users:id,name')->where('id', $id)->first();
    }

    /** Rutas activas en las que trabaja el usuario: todas con `routes-all-access`; si no, las que tiene asignadas. */
    public function getForUser(User $user): Collection
    {
        return $this->collectionRoute->newQuery()
            ->select(['collection_routes.id', 'collection_routes.name', 'collection_routes.color'])
            ->where('is_active', true)
            ->unless($user->can('routes-all-access'), fn ($query) => $query->whereHas('users', fn ($users) => $users->where('users.id', $user->id)))
            ->orderBy('name')
            ->get();
    }

    /** Los ids de sus rutas, o null si las ve todas. */
    public function idsLimitedTo(User $user): ?array
    {
        return $user->can('routes-all-access') ? null : $this->getForUser($user)->pluck('id')->all();
    }

    public function syncCollectors(CollectionRoute $route, array $userIds): void
    {
        $route->users()->sync($userIds);
    }
}
