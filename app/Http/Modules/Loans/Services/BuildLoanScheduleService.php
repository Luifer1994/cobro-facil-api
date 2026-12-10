<?php

namespace App\Http\Modules\Loans\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Holidays\Services\GetHolidaysService;
use App\Support\LoanCalculator;
use App\Support\Result;
use Carbon\CarbonImmutable;

/** Plan de cuotas con los festivos oficiales de los años que cubre el crédito. */
class BuildLoanScheduleService extends BaseService
{
    private const MAX_YEARS = 4;

    public function __construct(private GetHolidaysService $getHolidaysService) {}

    public function execute(array $terms): Result
    {
        try {
            $holidays = [];
            $firstYear = CarbonImmutable::parse($terms['start_date'])->year;
            for ($year = $firstYear; $year < $firstYear + self::MAX_YEARS; $year++) {
                $result = $this->getHolidaysService->execute($year);
                if (! $result->isSuccess()) {
                    return Result::failure(error: 'No pudimos cargar los festivos para armar las cuotas. Intenta de nuevo.', message: $result->getMessage());
                }
                foreach ($result->getData() as $holiday) {
                    $holidays[$holiday['date']] = $holiday['name'];
                }
            }

            return Result::success(data: LoanCalculator::schedule($terms, $holidays));
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos armar las cuotas.', message: $th->getMessage());
        }
    }
}
