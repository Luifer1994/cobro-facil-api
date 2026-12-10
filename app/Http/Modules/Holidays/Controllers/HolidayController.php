<?php

namespace App\Http\Modules\Holidays\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Holidays\Services\GetHolidaysService;
use Illuminate\Http\JsonResponse;

class HolidayController extends BaseController
{
    public function __construct(protected GetHolidaysService $getHolidaysService) {}

    public function getByYear(int $year): JsonResponse
    {
        return $this->response($this->getHolidaysService->execute($year));
    }
}
