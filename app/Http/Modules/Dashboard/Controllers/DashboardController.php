<?php

namespace App\Http\Modules\Dashboard\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Dashboard\Requests\GetDashboardRequest;
use App\Http\Modules\Dashboard\Services\GetDashboardService;
use App\Http\Modules\Dashboard\Services\GetDayStopsService;
use Illuminate\Http\JsonResponse;

class DashboardController extends BaseController
{
    public function __construct(
        protected GetDashboardService $getDashboardService,
        protected GetDayStopsService $getDayStopsService,
    ) {}

    public function business(GetDashboardRequest $request): JsonResponse
    {
        return $this->response($this->getDashboardService->execute($request->validated()));
    }

    public function dayStops(GetDashboardRequest $request): JsonResponse
    {
        return $this->response($this->getDayStopsService->execute($request->validated()));
    }
}
