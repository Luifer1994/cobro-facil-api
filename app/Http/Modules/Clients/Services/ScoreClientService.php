<?php

namespace App\Http\Modules\Clients\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Clients\Repositories\ClientRepository;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\BusinessDate;
use App\Support\PayScore;
use App\Support\Result;

/**
 * Recalcula y guarda el puntaje de cómo paga (App\Support\PayScore). Con `clientId`, el de ese cliente (después de un
 * pago, una anulación o un "no pagó"); sin él, el de todos los que tienen un crédito activo o ya tenían puntaje (cada
 * noche, porque las cuotas se vencen solas).
 */
class ScoreClientService extends BaseService
{
    public function __construct(
        private ClientRepository $clientRepository,
        private BusinessSettingRepository $businessSettingRepository,
    ) {}

    public function execute(?string $clientId = null): Result
    {
        try {
            $today = BusinessDate::today();
            $overdueAfter = (int) $this->businessSettingRepository->current()->overdue_after;
            $ids = $clientId ? collect([$clientId]) : $this->clientRepository->idsToScore();
            foreach ($ids as $id) {
                $evaluation = PayScore::evaluate($this->clientRepository->installmentsForHistory($id), $today, $overdueAfter);
                $this->clientRepository->saveScore($id, $evaluation);
            }

            return Result::success(message: $ids->count() === 1 ? 'Puntaje de 1 cliente al día.' : "Puntaje de {$ids->count()} clientes al día.", data: ['scored' => $ids->count()]);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos recalcular el puntaje.', message: $th->getMessage());
        }
    }
}
