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

    /** Público: los usa la página (calculadora y tarjeta), para que muestre los mismos festivos de la app. */
    public function getByCountry(string $country, int $year): JsonResponse
    {
        return $this->response($this->getHolidaysService->execute($year, $country));
    }
}
