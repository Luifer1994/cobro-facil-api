<?php

namespace App\Http\Modules\CashSessions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Models\CashSession;
use App\Http\Modules\CashSessions\Repositories\CashSessionRepository;
use App\Http\Modules\CashSessions\Resources\CashSessionResource;
use App\Http\Modules\CashSessions\Support\CashAccount;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Support\Money;
use App\Support\Result;

/**
 * Liquidar cuenta por cuenta (efectivo y cuentas personales): lo que debería tener, lo que tiene (contado o según la app
 * del banco), lo que entrega (en mano o transfiriendo a una cuenta del negocio) y lo que le queda, que pasa como base de
 * la siguiente caja en esa cuenta. Se guarda la cuenta completa; si alguna cuenta no cuadra pide una nota.
 * Sin `accounts` (versión anterior de la app) `counted_cash` es el efectivo y se entrega todo.
 */
class CloseCashSessionService extends BaseService
{
    public function __construct(
        private CashSessionRepository $cashSessionRepository,
        private CollectionRouteRepository $collectionRouteRepository,
    ) {}

    public function execute(string $id, array $data): Result
    {
        try {
            $session = $this->cashSessionRepository->getById($id);
            $routeIds = $this->collectionRouteRepository->getForUser(auth()->user())->pluck('id')->all();
            if ($session && ! in_array((string) $session->user_id, $this->cashSessionRepository->visibleUserIds($routeIds, (string) auth()->id()), true)) {
                $session = null;
            }
            if (! $session) {
                return Result::failure(error: 'No encontramos esa caja.', code: 404);
            }
            if ($session->status !== CashSession::STATUS_OPEN) {
                return Result::failure(error: 'Esa caja ya está cerrada.', code: 422);
            }

            return $this->cashSessionRepository->whileOpen($session, fn () => $this->settle($session, $data));
        } catch (\DomainException $exception) {
            return Result::failure(error: $exception->getMessage(), code: 422);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos liquidar la caja.', message: $th->getMessage());
        }
    }

    /** La cuenta y el cierre, con la caja bloqueada. */
    private function settle(CashSession $session, array $data): Result
    {
        $now = now();
        $totals = $this->cashSessionRepository->totals($session->user_id, $session->opened_at->toDateTimeString(), $now->toDateTimeString(), $session->id);
        $expected = CashAccount::expected($session->base_amount, $totals);
        $rows = $this->accountRows($totals['accounts'], $data);
        if (is_string($rows)) {
            return Result::failure(error: $rows, code: 422);
        }
        $counted = array_sum(array_column($rows, 'counted'));
        $difference = $counted - $expected;
        $note = isset($data['note']) ? trim($data['note']) ?: null : null;
        $off = array_filter($rows, fn ($row) => $row['counted'] !== $row['expected']);
        if ($off !== [] && ! $note) {
            return Result::failure(error: 'No cuadra por '.Money::format(abs($difference ?: array_sum(array_map(fn ($row) => abs($row['counted'] - $row['expected']), $off)))).': escribe una nota con lo que pasó.', code: 422);
        }
        $this->cashSessionRepository->saveAccounts($session, $rows);

        $closed = $this->cashSessionRepository->close($session, [
            'status' => CashSession::STATUS_CLOSED,
            'closed_at' => $now,
            'closed_by' => auth()->id(),
            'totals' => $totals,
            'expected_cash' => $expected,
            'counted_cash' => $counted,
            'difference' => $difference,
            'close_note' => $note,
        ]);
        $message = $difference === 0 ? 'Caja liquidada: cuadra.' : ($difference > 0 ? 'Caja liquidada: sobran ' : 'Caja liquidada: faltan ').($difference ? Money::format(abs($difference)).'.' : '');

        return Result::success(message: trim($message), data: (new CashSessionResource($closed))->resolve());
    }

    /**
     * Las filas de cada cuenta al cerrar. `accounts`: [{ payment_method_id, counted, delivered, delivered_to_id }] de las
     * cuentas de la caja; la que no venga se toma como que tiene lo esperado y lo entrega todo.
     *
     * @return array<int, array<string, mixed>>|string el mensaje si algo no cuadra
     */
    private function accountRows(array $accounts, array $data): array|string
    {
        $input = collect($data['accounts'] ?? [])->keyBy(fn ($row) => (string) $row['payment_method_id']);
        if ($input->isEmpty() && isset($data['counted_cash'])) {
            $cash = collect($accounts)->firstWhere('is_system', true);
            $input = collect([(string) $cash['payment_method_id'] => ['counted' => (int) $data['counted_cash'], 'delivered' => (int) $data['counted_cash']]]);
        }

        $rows = [];
        foreach ($accounts as $account) {
            $given = $input->get((string) $account['payment_method_id']);
            $counted = (int) ($given['counted'] ?? max(0, $account['expected']));
            $delivered = (int) ($given['delivered'] ?? $counted);
            if ($counted < 0 || $delivered < 0) {
                return 'Los valores no pueden ser negativos.';
            }
            if ($delivered > $counted) {
                return "En {$account['name']} no puede entregar más de lo que tiene (".Money::format($counted).').';
            }
            $rows[] = [
                'payment_method_id' => $account['payment_method_id'],
                'base_amount' => $account['base'],
                'expected' => $account['expected'],
                'counted' => $counted,
                'delivered' => $delivered,
                'delivered_to_id' => $delivered > 0 ? ($given['delivered_to_id'] ?? null) : null,
                'kept' => $counted - $delivered,
            ];
        }

        return $rows;
    }
}
