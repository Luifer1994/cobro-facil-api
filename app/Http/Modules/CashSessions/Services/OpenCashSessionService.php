<?php

namespace App\Http\Modules\CashSessions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Models\CashSession;
use App\Http\Modules\CashSessions\Repositories\CashSessionRepository;
use App\Http\Modules\CashSessions\Resources\CashSessionResource;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Support\BusinessDate;
use App\Support\Money;
use App\Support\Result;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * Abre la caja de un usuario con la base con la que sale, repartida en sus cuentas (efectivo y sus cuentas personales:
 * p. ej. 150.000 en efectivo y 100.000 en su Nequi). La caja es suya: sirve en todas sus rutas. Cuenta desde su
 * última liquidación de hoy (o desde que empezó el día): lo que hizo antes de que la abrieran también entra. Una sola
 * caja abierta por usuario. Quien liquida puede abrir la de quienes trabajan en sus rutas y la suya.
 */
class OpenCashSessionService extends BaseService
{
    public function __construct(
        private CashSessionRepository $cashSessionRepository,
        private CollectionRouteRepository $collectionRouteRepository,
        private UserRepository $userRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            $routeIds = $this->collectionRouteRepository->getForUser(auth()->user())->pluck('id')->all();
            $userId = (string) $data['user_id'];
            $user = in_array($userId, $this->cashSessionRepository->visibleUserIds($routeIds, (string) auth()->id()), true) ? $this->userRepository->getById($userId) : null;
            if (! $user) {
                return Result::failure(error: 'Ese usuario no trabaja en tus rutas.', code: 422);
            }
            if ($this->cashSessionRepository->openFor($userId)) {
                return Result::failure(error: "{$user->name} ya tiene una caja abierta: liquídala primero.", code: 422);
            }

            // La base va repartida en sus cuentas: el efectivo y sus cuentas personales.
            $hands = $this->cashSessionRepository->handAccountsOf($userId)->keyBy(fn ($row) => (string) $row->id);
            $cashId = (string) $hands->firstWhere('is_system', true)?->id;
            $parts = collect($data['accounts'] ?? [['payment_method_id' => $cashId, 'amount' => (int) ($data['base_amount'] ?? 0)]])
                ->map(fn ($row) => ['payment_method_id' => (string) $row['payment_method_id'], 'base_amount' => (int) $row['amount']]);
            if ($parts->contains(fn ($row) => ! $hands->has($row['payment_method_id']))) {
                return Result::failure(error: 'La base solo puede ir en efectivo o en las cuentas personales de '.$user->name.'.', code: 422);
            }
            if (! $parts->contains('payment_method_id', $cashId)) {
                $parts->push(['payment_method_id' => $cashId, 'base_amount' => 0]);
            }
            $base = (int) $parts->sum('base_amount');

            [$dayStart] = BusinessDate::range(BusinessDate::today());
            $last = $this->cashSessionRepository->lastClosedSince($userId, $dayStart);
            $session = $this->cashSessionRepository->open([
                'id' => (string) Str::uuid7(),
                'collection_route_id' => null,
                'user_id' => $userId,
                'status' => CashSession::STATUS_OPEN,
                'base_amount' => $base,
                'opened_at' => $last?->closed_at ?? $dayStart,
                'opened_by' => auth()->id(),
                'open_note' => isset($data['note']) ? trim($data['note']) ?: null : null,
            ], $parts->all());

            return Result::success(
                message: "Caja abierta a {$user->name} con base de ".Money::format($base).'.',
                data: (new CashSessionResource($this->cashSessionRepository->getById($session->id)))->resolve(),
                code: 201,
            );
        } catch (UniqueConstraintViolationException) {
            return Result::failure(error: 'Ya tiene una caja abierta: liquídala primero.', code: 422);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos abrir la caja.', message: $th->getMessage());
        }
    }
}
