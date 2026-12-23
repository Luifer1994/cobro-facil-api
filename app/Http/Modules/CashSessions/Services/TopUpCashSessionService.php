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
            // A dónde llega, repartida si hace falta: efectivo y las cuentas personales de quien tiene la caja (p. ej. una
            // parte en efectivo y otra consignada a su Nequi). Sin `accounts`, todo a `payment_method_id` (o efectivo).
            $hands = $this->cashSessionRepository->handAccountsOf((string) $session->user_id);
            $cashId = (string) $hands->firstWhere('is_system', true)?->id;
            $parts = collect($data['accounts'] ?? [['payment_method_id' => $data['payment_method_id'] ?? $cashId, 'amount' => (int) ($data['amount'] ?? 0)]])
                ->map(fn ($row) => ['payment_method_id' => (string) ($row['payment_method_id'] ?: $cashId), 'amount' => (int) $row['amount']])
                ->filter(fn ($row) => $row['amount'] > 0)->values();
            if ($parts->isEmpty()) {
                return Result::failure(error: 'Escribe cuánto le recargas.', code: 422);
            }
            if ($parts->contains(fn ($row) => ! $hands->contains(fn ($hand) => (string) $hand->id === $row['payment_method_id']))) {
                return Result::failure(error: 'La recarga solo puede ir en efectivo o a una cuenta personal de '.$session->collector->name.'.', code: 422);
            }
            $note = isset($data['note']) ? trim($data['note']) ?: null : null;
            $this->cashSessionRepository->whileOpen($session, function () use ($session, $parts, $cashId, $note) {
                foreach ($parts as $part) {
                    $this->cashSessionRepository->addTopUp($session, [
                        'amount' => $part['amount'],
                        // El efectivo se guarda sin medio (como las recargas de antes).
                        'payment_method_id' => $part['payment_method_id'] === $cashId ? null : $part['payment_method_id'],
                        'note' => $note,
                        'created_by' => auth()->id(),
                    ]);
                }
                $this->cashSessionRepository->saveAccounts($session, $parts->map(fn ($row) => ['payment_method_id' => $row['payment_method_id']])->all());
                // La recarga cambia lo que el cobrador ve de su caja: que baje en su próxima sincronización.
                $session->touchSync();
            });
            $total = (int) $parts->sum('amount');

            return Result::success(message: 'Base recargada con '.Money::format($total).': '.$session->collector->name.' ya la ve en su celular.', data: ['id' => $session->id]);
        } catch (\DomainException $exception) {
            return Result::failure(error: $exception->getMessage(), code: 422);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos recargar la base.', message: $th->getMessage());
        }
    }
}
