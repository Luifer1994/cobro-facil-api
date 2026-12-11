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
 * Liquidar: con el efectivo que entregó el cobrador se cierra la caja y queda guardada la cuenta (lo esperado, lo
 * contado y la diferencia). Después se puede abrir la siguiente (otro turno o el día siguiente).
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
            $now = now();
            $totals = $this->cashSessionRepository->totals($session->user_id, $session->opened_at->toDateTimeString(), $now->toDateTimeString(), $session->id);
            $expected = CashAccount::expected($session->base_amount, $totals);
            $counted = (int) $data['counted_cash'];
            $difference = $counted - $expected;
            $note = isset($data['note']) ? trim($data['note']) ?: null : null;
            if ($difference !== 0 && ! $note) {
                return Result::failure(error: 'No cuadra por '.Money::format(abs($difference)).': escribe una nota con lo que pasó.', code: 422);
            }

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
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos liquidar la caja.', message: $th->getMessage());
        }
    }
}
