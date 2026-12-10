<?php

namespace App\Http\Modules\Dashboard\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Dashboard\Requests\GetDashboardRequest;
use App\Http\Modules\Dashboard\Services\GetDashboardService;
use Illuminate\Http\JsonResponse;

class DashboardController extends BaseController
{
    public function __construct(protected GetDashboardService $getDashboardService) {}

    public function business(GetDashboardRequest $request): JsonResponse
    {
        return $this->response($this->getDashboardService->execute($request->validated()));
    }
}
