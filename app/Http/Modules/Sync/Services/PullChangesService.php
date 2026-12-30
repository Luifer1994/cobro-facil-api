<?php

namespace App\Http\Modules\Sync\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Repositories\CashSessionRepository;
use App\Http\Modules\CashSessions\Support\CashAccount;
use App\Http\Modules\Holidays\Repositories\HolidayRepository;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Http\Modules\Sync\Support\SyncScope;
use App\Http\Modules\Sync\Support\SyncSerializer;
use App\Support\Country;
use App\Support\Result;
use Illuminate\Support\Collection;

/**
 * Lo que cambió en la ruta activa desde el cursor del celular, por páginas.
 *
 * Cursor seguro: cada tabla trae hasta `limit` filas en orden de versión. Si alguna se llenó, el cursor nuevo es la menor
 * de las últimas versiones de las tablas llenas y se quitan las filas más nuevas (bajan en la siguiente página): así no
 * se salta nada. Solo bajan filas asentadas (hace más de SETTLE_SECONDS) para no adelantar el cursor sobre una
 * transacción que todavía no termina.
 *
 * `scope`: lo que baja según sus permisos (SyncScope); si cambia, el celular baja la copia de nuevo.
 *
 * `my_box`: la caja abierta de quien sincroniza con su cuenta calculada en el servidor (todas sus rutas, por cuenta) en
 * ese momento. El celular solo guarda una ruta a la vez: con esto su caja cuadra aunque haya cobrado en otra ruta u
 * otro celular; encima suma solo lo que aún no ha subido.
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
        private CashSessionRepository $cashSessionRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            $routeId = app('active_route_id');
            $userId = (string) auth()->id();
            $scope = SyncScope::for(auth()->user());
            $cursor = (int) ($data['cursor'] ?? 0);
            $limit = min((int) ($data['limit'] ?? 500), self::MAX_LIMIT);
            $settled = now()->subSeconds(self::SETTLE_SECONDS)->toDateTimeString();
            $since = now()->subDays(self::PAYMENTS_DAYS)->toDateTimeString();
            $reset = $cursor > $this->changes->lastVersion();
            if ($reset) {
                $cursor = 0;
            }
            if ($cursor === 0) {
                // Primera descarga: sin ventana de asentamiento (no hay nada en vuelo que adelantar).
                $settled = now()->addSecond()->toDateTimeString();
            }

            $tables = [
                'loans' => $scope->route ? $this->changes->loans($routeId, $cursor, $limit, $settled) : collect(),
                'clients' => match (true) {
                    $scope->allClients => $this->changes->allClients($cursor, $limit, $settled),
                    $scope->route => $this->changes->clients($routeId, $userId, $cursor, $limit, $settled),
                    default => collect(),
                },
                'payments' => $scope->payments ? $this->changes->payments($routeId, $cursor, $limit, $settled, $since) : collect(),
                'visits' => $scope->route ? $this->changes->visits($routeId, $cursor, $limit, $settled, $since) : collect(),
                'expenses' => $scope->expenses ? $this->changes->expenses($routeId, $cursor, $limit, $settled, $since) : collect(),
                'expense_categories' => $this->changes->expenseCategories($cursor, $limit, $settled),
                'payment_methods' => $this->changes->paymentMethods($cursor, $limit, $settled),
                'settings' => $this->changes->settings($cursor, $limit, $settled),
                'routes' => $this->changes->routes($routeId, $cursor, $limit, $settled),
                'visit_notes' => $this->changes->visitNotes($cursor, $limit, $settled),
                'cash_sessions' => $this->changes->cashSessions($userId, $cursor, $limit, $settled, now()->subDays(7)->toDateTimeString()),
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
            $country = Country::current()->code;

            return Result::success(message: self::MESSAGE_GETS_SUCCESS, data: [
                'cursor' => $next,
                'has_more' => $hasMore,
                'reset' => $reset,
                // Con otro país cambian la moneda y los festivos: el celular baja la copia de nuevo.
                'scope' => $scope->key().($country === Country::DEFAULT ? '' : ':'.$country),
                'server_time' => now()->toIso8601String(),
                'route_id' => $routeId,
                'changes' => [
                    ...$serializer->tables($tables),
                    'holidays' => $cursor === 0
                        ? $this->holidayRepository->getByYear($year, $country)->concat($this->holidayRepository->getByYear($year + 1, $country))
                            ->map(fn ($holiday) => ['date' => substr((string) $holiday->date, 0, 10), 'name' => $holiday->name])->values()->all()
                        : [],
                ],
                'my_box' => $this->myBox($userId),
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

    /** La caja abierta del usuario con su cuenta de ahora (todas sus rutas), o null. */
    private function myBox(string $userId): ?array
    {
        $open = $this->cashSessionRepository->openFor($userId);
        if (! $open) {
            return null;
        }
        $totals = $this->cashSessionRepository->totals($userId, $open->opened_at->toDateTimeString(), now()->toDateTimeString(), $open->id);

        return [
            'id' => $open->id,
            'opened_at' => $open->opened_at->toIso8601String(),
            'base_amount' => $open->base_amount,
            'totals' => $totals,
            'expected' => CashAccount::expected($open->base_amount, $totals),
            'as_of' => now()->toIso8601String(),
        ];
    }
}
