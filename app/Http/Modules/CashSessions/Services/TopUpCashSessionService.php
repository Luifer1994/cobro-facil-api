<?php

namespace App\Http\Modules\CashSessions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Models\CashSession;
use App\Http\Modules\CashSessions\Repositories\CashSessionRepository;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Support\Money;
use App\Support\Result;

/** Recarga de base durante la caja abierta (p. ej. para entregar un crédito grande). El cobrador la ve en su celular. */
class TopUpCashSessionService extends BaseService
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
            if (! $session || $session->status !== CashSession::STATUS_OPEN) {
                return Result::failure(error: 'Esa caja no está abierta.', code: 422);
            }
            $this->cashSessionRepository->addTopUp($session, ['amount' => (int) $data['amount'], 'note' => isset($data['note']) ? trim($data['note']) ?: null : null, 'created_by' => auth()->id()]);
            // La recarga cambia lo que el cobrador ve de su caja: que baje en su próxima sincronización.
            $session->touchSync();

            return Result::success(message: 'Base recargada con '.Money::format((int) $data['amount']).': '.$session->collector->name.' ya la ve en su celular.', data: ['id' => $session->id]);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos recargar la base.', message: $th->getMessage());
        }
    }
}
