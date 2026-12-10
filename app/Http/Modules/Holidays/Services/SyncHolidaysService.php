<?php

namespace App\Http\Modules\Holidays\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Holidays\Models\Holiday;
use App\Http\Modules\Holidays\Repositories\HolidayRepository;
use App\Support\NagerHolidayClient;
use App\Support\Result;

/** Trae los festivos del año de la API pública y reemplaza los guardados (así entra un festivo nuevo por ley). */
class SyncHolidaysService extends BaseService
{
    public function __construct(
        private HolidayRepository $holidayRepository,
        private NagerHolidayClient $nagerHolidayClient,
    ) {}

    public function execute(int $year): Result
    {
        try {
            $holidays = $this->nagerHolidayClient->fetch($year, Holiday::COUNTRY);
            if ($holidays === []) {
                return Result::failure(error: "La API no devolvió festivos para {$year}");
            }

            $this->holidayRepository->replaceYear($year, $holidays);

            return Result::success(message: count($holidays)." festivos de {$year} al día", data: $holidays);
        } catch (\Throwable $th) {
            return Result::failure(error: "No pudimos traer los festivos de {$year}", message: $th->getMessage());
        }
    }
}
