<?php

namespace App\Http\Modules\Holidays\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Holidays\Repositories\HolidayRepository;
use App\Support\NagerHolidayClient;
use App\Support\Result;

/** Trae los festivos de un país en el año de la API pública y reemplaza los guardados (así entra uno nuevo por ley). */
class SyncHolidaysService extends BaseService
{
    public function __construct(
        private HolidayRepository $holidayRepository,
        private NagerHolidayClient $nagerHolidayClient,
    ) {}

    public function execute(int $year, string $country): Result
    {
        try {
            $holidays = $this->nagerHolidayClient->fetch($year, $country);
            if ($holidays === []) {
                return Result::failure(error: "La API no devolvió festivos para {$country} en {$year}");
            }

            $this->holidayRepository->replaceYear($year, $country, $holidays);

            return Result::success(message: count($holidays)." festivos de {$country} en {$year} al día", data: $holidays);
        } catch (\Throwable $th) {
            return Result::failure(error: "No pudimos traer los festivos de {$country} en {$year}", message: $th->getMessage());
        }
    }
}
