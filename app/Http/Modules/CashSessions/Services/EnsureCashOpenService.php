<?php

namespace App\Http\Modules\CashSessions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Repositories\CashSessionRepository;
use App\Support\Result;
use Carbon\CarbonInterface;

/**
 * Sin caja abierta no se mueve plata en la calle: cobrar, prestar o gastar pide que quien lo hace tenga su caja abierta
 * en esa ruta a la hora real del movimiento (lo hecho sin señal con la caja abierta vale aunque suba después). Quien
 * liquida (cash-settle, la oficina) no la necesita.
 */
class EnsureCashOpenService extends BaseService
{
    public const MESSAGE = 'No tienes la caja abierta en esta ruta: pide en la oficina que te la abran (puede ser con base en cero).';

    public function __construct(private CashSessionRepository $cashSessionRepository) {}

    public function execute(string $routeId, CarbonInterface $moment): Result
    {
        $user = auth()->user();
        if (! $user || $user->can('cash-settle')) {
            return Result::success();
        }

        return $this->cashSessionRepository->coveredAt((string) $user->id, $routeId, $moment->toDateTimeString())
            ? Result::success()
            : Result::failure(error: self::MESSAGE, code: 422);
    }
}
