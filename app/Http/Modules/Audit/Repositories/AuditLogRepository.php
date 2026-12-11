<?php

namespace App\Http\Modules\Audit\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Audit\Models\AuditLog;
use App\Support\BusinessDate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AuditLogRepository extends BaseRepository
{
    public function __construct(protected AuditLog $auditLog)
    {
        parent::__construct($auditLog);
    }

    /** Lo más nuevo primero (por cuándo pasó en la calle). */
    public function getAll(array $filters, int $limit): LengthAwarePaginator
    {
        return $this->filtered($filters)->orderByDesc('occurred_at')->orderByDesc('created_at')->paginate($limit);
    }

    /** Cuántos movimientos hay por categoría con los mismos filtros (sin el de categoría), para los chips. */
    public function countByCategory(array $filters): Collection
    {
        return $this->filtered([...$filters, 'category' => null])
            ->groupBy('category')
            ->selectRaw('category, count(*) as total')
            ->pluck('total', 'category')
            ->map(fn ($total) => (int) $total);
    }

    /** Quiénes aparecen en la bitácora (para el filtro de persona), con su nombre más reciente. */
    public function people(): Collection
    {
        return $this->auditLog->newQuery()
            ->whereNotNull('user_id')
            ->where(fn ($query) => $this->withoutHidden($query))
            ->selectRaw('user_id, max(user_name) as user_name, count(*) as total')
            ->groupBy('user_id')
            ->orderBy('user_name')
            ->get();
    }

    /** Lo que hizo un usuario oculto (root) no se le muestra a nadie más; root lo ve todo. */
    private function withoutHidden($query)
    {
        if (auth()->user()?->is_hidden) {
            return $query;
        }

        return $query->whereNull('user_id')->orWhereNotIn('user_id', fn ($hidden) => $hidden->select('id')->from('users')->where('is_hidden', true));
    }

    private function filtered(array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return $this->auditLog->newQuery()
            ->where(fn ($query) => $this->withoutHidden($query))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['user_id'] ?? null, fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($filters['route_id'] ?? null, fn ($query, $routeId) => $query->where('collection_route_id', $routeId))
            ->when($filters['via'] ?? null, fn ($query, $via) => $query->where('via', $via))
            ->when($filters['subject_type'] ?? null, fn ($query, $type) => $query->where('subject_type', $type))
            ->when($filters['subject_id'] ?? null, fn ($query, $id) => $query->where('subject_id', $id))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('occurred_at', '>=', BusinessDate::range($from)[0]))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('occurred_at', '<=', BusinessDate::range($to)[1]))
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('summary', 'ilike', "%{$search}%")
                ->orWhere('detail', 'ilike', "%{$search}%")
                ->orWhere('user_name', 'ilike', "%{$search}%")));
    }
}
