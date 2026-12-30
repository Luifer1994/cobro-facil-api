<?php

namespace App\Http\Modules\Holidays\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Holidays\Repositories\HolidayRepository;
use App\Support\Country;
use App\Support\Result;

/** Festivos de un año en el país del negocio (o en `$country`). Si aún no están guardados, se traen de la API pública en ese momento. */
class GetHolidaysService extends BaseService
{
    private const PUBLIC_YEARS = 3;

    public function __construct(
        private HolidayRepository $holidayRepository,
        private SyncHolidaysService $syncHolidaysService,
    ) {}

    public function execute(int $year, ?string $country = null): Result
    {
        try {
            // Desde afuera solo los años que mira un crédito: así nadie llena la base pidiendo años sueltos.
            if ($country && ($year < now()->year || $year > now()->year + self::PUBLIC_YEARS)) {
                return Result::failure(error: 'No tenemos los festivos de ese año.', code: 404);
            }
            $country ??= Country::current()->code;
            $holidays = $this->holidayRepository->getByYear($year, $country);
            if ($holidays->isEmpty()) {
                $synced = $this->syncHolidaysService->execute($year, $country);

                return $synced->isSuccess()
                    ? Result::success(message: self::MESSAGE_GETS_SUCCESS, data: $synced->getData())
                    : $synced;
            }

            return Result::success(message: self::MESSAGE_GETS_SUCCESS, data: $holidays->map(fn ($holiday) => [
                'date' => $holiday->date->format('Y-m-d'),
                'name' => $holiday->name,
            ])->values());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
