<?php

namespace App\Http\Modules\Settings\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Settings\Requests\UpdateSettingsRequest;
use App\Http\Modules\Settings\Services\GetSettingsService;
use App\Http\Modules\Settings\Services\UpdateSettingsService;
use Illuminate\Http\JsonResponse;

class SettingController extends BaseController
{
    public function __construct(
        protected GetSettingsService $getSettingsService,
        protected UpdateSettingsService $updateSettingsService,
    ) {}

    public function show(): JsonResponse
    {
        return $this->response($this->getSettingsService->execute());
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        return $this->response($this->updateSettingsService->execute($request->validated()));
    }
}
