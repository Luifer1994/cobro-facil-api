<?php

namespace App\Http\Modules\Sync\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Expenses\Repositories\ExpenseCategoryRepository;
use App\Http\Modules\Holidays\Repositories\HolidayRepository;
use App\Http\Modules\Payments\Repositories\VisitNoteRepository;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Http\Modules\Sync\Support\SyncSerializer;
use App\Support\Result;
use Illuminate\Support\Collection;

/**
 * Lo que cambió en la ruta activa desde el cursor del celular, por páginas.
 *
 * Cursor seguro: cada tabla trae hasta `limit` filas en orden de versión. Si alguna se llenó, el cursor nuevo es la menor
 * de las últimas versiones de las tablas llenas y se quitan las filas más nuevas (bajan en la siguiente página): así no
 * se salta nada. Solo bajan filas asentadas (hace más de SETTLE_SECONDS) para no adelantar el cursor sobre una
 * transacción que todavía no termina.
 */
class PullChangesService extends BaseService
{
    public const SETTLE_SECONDS = 2;

    public const PAYMENTS_DAYS = 60;

    public const MAX_LIMIT = 1000;

    public function __construct(
        private SyncChangeRepository $changes,
        private BusinessSettingRepository $businessSettingRepository,
        private HolidayRepository $holidayRepository,
        private ExpenseCategoryRepository $expenseCategoryRepository,
        private VisitNoteRepository $visitNoteRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            $routeId = app('active_route_id');
            $userId = (string) auth()->id();
            $cursor = (int) ($data['cursor'] ?? 0);
            $limit = min((int) ($data['limit'] ?? 500), self::MAX_LIMIT);
            $settled = now()->subSeconds(self::SETTLE_SECONDS)->toDateTimeString();
            $since = now()->subDays(self::PAYMENTS_DAYS)->toDateTimeString();
            $reset = $cursor > $this->changes->lastVersion();
            if ($reset) {
                $cursor = 0;
            }
            if ($cursor === 0) {
                // Categorías de gasto y notas rápidas con que nace el negocio: que ya estén en la primera descarga.
                $this->expenseCategoryRepository->ensureDefaults();
                $this->visitNoteRepository->getActive();
                $settled = now()->addSecond()->toDateTimeString();
            }

            $tables = [
                'loans' => $this->changes->loans($routeId, $cursor, $limit, $settled),
                'clients' => $this->changes->clients($routeId, $userId, $cursor, $limit, $settled),
                'payments' => $this->changes->payments($routeId, $cursor, $limit, $settled, $since),
                'visits' => $this->changes->visits($routeId, $cursor, $limit, $settled, $since),
                'expenses' => $this->changes->expenses($routeId, $cursor, $limit, $settled, $since),
                'expense_categories' => $this->changes->expenseCategories($cursor, $limit, $settled),
                'payment_methods' => $this->changes->paymentMethods($cursor, $limit, $settled),
                'settings' => $this->changes->settings($cursor, $limit, $settled),
                'routes' => $this->changes->routes($routeId, $cursor, $limit, $settled),
                'visit_notes' => $this->changes->visitNotes($cursor, $limit, $settled),
                'cash_sessions' => $this->changes->cashSessions($routeId, $userId, $cursor, $limit, $settled, now()->subDays(7)->toDateTimeString()),
            ];
            $deletions = $this->changes->deletions($routeId, $cursor, $limit, $settled);

            [$next, $hasMore] = $this->safeCursor([...$tables, '__deletions' => $deletions], $cursor, $limit);
            $tables = array_map(fn (Collection $rows) => $rows->filter(fn ($row) => (int) $row->sync_version <= $next)->values(), $tables);
            $deletions = $deletions->filter(fn ($row) => (int) $row->sync_version <= $next)->values();

            // Un cliente que entra a la ruta con un crédito nuevo puede tener versión vieja (≤ cursor): el pull por versión
            // no lo traería. Los de versión nueva ya bajan en orden con su tabla.
            $known = $tables['clients']->pluck('id')->all();
            $missing = $tables['loans']->pluck('client_id')->diff($known)->unique()->values()->all();
            $old = $this->changes->clientsByIds($missing)->filter(fn ($client) => (int) $client->sync_version <= $cursor);
            $tables['clients'] = $tables['clients']->concat($old)->values();

            $serializer = new SyncSerializer($this->businessSettingRepository->current()->overdue_after);
            $year = (int) now()->year;

            return Result::success(message: self::MESSAGE_GETS_SUCCESS, data: [
                'cursor' => $next,
                'has_more' => $hasMore,
                'reset' => $reset,
                'server_time' => now()->toIso8601String(),
                'route_id' => $routeId,
                'changes' => [
                    ...$serializer->tables($tables),
                    'holidays' => $cursor === 0
                        ? $this->holidayRepository->getByYear($year)->concat($this->holidayRepository->getByYear($year + 1))
                            ->map(fn ($holiday) => ['date' => substr((string) $holiday->date, 0, 10), 'name' => $holiday->name])->values()->all()
                        : [],
                ],
                'deletions' => $deletions->map(fn ($row) => ['table' => $this->deletedTable($row->table_name), 'id' => $row->record_id])->values()->all(),
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos bajar los cambios.', message: $th->getMessage());
        }
    }

    /** @param  array<string, Collection>  $tables */
    private function safeCursor(array $tables, int $cursor, int $limit): array
    {
        $full = collect($tables)->filter(fn (Collection $rows) => $rows->count() >= $limit);
        if ($full->isNotEmpty()) {
            return [(int) $full->map(fn (Collection $rows) => (int) $rows->last()->sync_version)->min(), true];
        }
        $max = collect($tables)->map(fn (Collection $rows) => (int) ($rows->max('sync_version') ?? 0))->max();

        return [max($cursor, (int) $max), false];
    }

    /** El nombre de la tabla en el celular (collection_visits se llama visits allá). */
    private function deletedTable(string $table): string
    {
        return match ($table) {
            'collection_visits' => 'visits',
            'business_settings' => 'settings',
            'collection_routes' => 'routes',
            'cash_sessions' => 'cash_sessions',
            default => $table,
        };
    }
}
