<?php

namespace App\Http\Modules\CashSessions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Models\CashSession;
use App\Http\Modules\CashSessions\Repositories\CashSessionRepository;
use App\Http\Modules\CashSessions\Resources\CashSessionResource;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Support\Result;

/** Una caja con su cuenta (en vivo si sigue abierta), para liquidar a un cobrador. */
class GetCashSessionService extends BaseService
{
    public function __construct(
        private CashSessionRepository $cashSessionRepository,
        private CollectionRouteRepository $collectionRouteRepository,
    ) {}

    public function execute(string $id): Result
    {
        try {
            $session = $this->cashSessionRepository->getById($id);
            $routeIds = $this->collectionRouteRepository->getForUser(auth()->user())->pluck('id')->all();
            if (! $session || ! in_array((string) $session->user_id, $this->cashSessionRepository->visibleUserIds($routeIds, (string) auth()->id()), true)) {
                return Result::failure(error: 'No encontramos esa caja.', code: 404);
            }
            $live = $session->status === CashSession::STATUS_OPEN
                ? $this->cashSessionRepository->totals($session->user_id, $session->opened_at->toDateTimeString(), now()->toDateTimeString(), $session->id)
                : null;

            // Sus cuentas (para recargar o abrir la siguiente) y, ya liquidada, lo que le quedó en cada una (base sugerida).
            $data = [
                ...(new CashSessionResource($session, $live))->resolve(),
                'hand_accounts' => $this->cashSessionRepository->handAccountsOf((string) $session->user_id)->map(fn ($row) => ['id' => $row->id, 'name' => $row->name, 'is_system' => (bool) $row->is_system, 'logo_url' => $row->logo_url])->values()->all(),
                'next_base' => $session->status === CashSession::STATUS_CLOSED ? $session->accounts->where('kept', '>', 0)->mapWithKeys(fn ($account) => [$account->payment_method_id => (int) $account->kept])->all() : [],
            ];

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: $data);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
