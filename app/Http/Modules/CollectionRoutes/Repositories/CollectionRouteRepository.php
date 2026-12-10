<?php

namespace App\Http\Modules\CollectionRoutes\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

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

    public function syncCollectors(CollectionRoute $route, array $userIds): void
    {
        $route->users()->sync($userIds);
    }
}
