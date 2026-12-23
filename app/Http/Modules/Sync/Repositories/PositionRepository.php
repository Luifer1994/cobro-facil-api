<?php

namespace App\Http\Modules\Sync\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Sync\Models\Position;
use Illuminate\Support\Collection;

/** El rastro GPS de los cobradores. */
class PositionRepository extends BaseRepository
{
    public function __construct(protected Position $position)
    {
        parent::__construct($position);
    }

    /** Guarda los puntos ignorando los que ya llegaron (el id lo pone el celular). Devuelve cuántos eran nuevos. */
    public function saveMany(array $rows): int
    {
        return $this->position->newQuery()->insertOrIgnore($rows);
    }

    /** Última posición de cada cobrador desde `since` (panel "En vivo"). `routeIds` null: todas las rutas. */
    public function latestSince(string $since, ?string $routeId = null, ?array $routeIds = null): Collection
    {
        return $this->position->newQuery()
            ->selectRaw('distinct on (positions.user_id) positions.*, users.name as user_name')
            ->join('users', 'users.id', '=', 'positions.user_id')
            ->where('positions.recorded_at', '>=', $since)
            ->when($routeId, fn ($query) => $query->where('positions.collection_route_id', $routeId))
            ->when($routeIds !== null, fn ($query) => $query->whereIn('positions.collection_route_id', $routeIds))
            ->orderBy('positions.user_id')
            ->orderByDesc('positions.recorded_at')
            ->get();
    }

    /** Rastro de un cobrador entre dos horas (para dibujar su recorrido). `routeIds` null: todas las rutas. */
    public function trail(string $userId, string $from, string $to, ?array $routeIds = null): Collection
    {
        return $this->position->newQuery()
            ->where('user_id', $userId)
            ->whereBetween('recorded_at', [$from, $to])
            ->when($routeIds !== null, fn ($query) => $query->whereIn('collection_route_id', $routeIds))
            ->orderBy('recorded_at')
            ->get(['latitude', 'longitude', 'accuracy', 'recorded_at']);
    }
}
