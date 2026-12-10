<?php

namespace App\Http\Modules\Holidays\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Holidays\Repositories\HolidayRepository;
use App\Support\Result;

/** Festivos de un año. Si aún no están guardados, se traen de la API pública en ese momento. */
class GetHolidaysService extends BaseService
{
    public function __construct(
        private HolidayRepository $holidayRepository,
        private SyncHolidaysService $syncHolidaysService,
    ) {}

    public function execute(int $year): Result
    {
        try {
            $holidays = $this->holidayRepository->getByYear($year);
            if ($holidays->isEmpty()) {
                $synced = $this->syncHolidaysService->execute($year);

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
