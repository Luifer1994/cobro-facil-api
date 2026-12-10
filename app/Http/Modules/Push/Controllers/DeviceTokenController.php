<?php

namespace App\Http\Modules\Push\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Push\Requests\RegisterDeviceTokenRequest;
use App\Http\Modules\Push\Requests\RemoveDeviceTokenRequest;
use App\Http\Modules\Push\Services\RegisterDeviceTokenService;
use App\Http\Modules\Push\Services\RemoveDeviceTokenService;
use Illuminate\Http\JsonResponse;

class DeviceTokenController extends BaseController
{
    public function __construct(
        protected RegisterDeviceTokenService $registerDeviceTokenService,
        protected RemoveDeviceTokenService $removeDeviceTokenService,
    ) {}

    public function store(RegisterDeviceTokenRequest $request): JsonResponse
    {
        return $this->response($this->registerDeviceTokenService->execute($request->validated()));
    }

    public function destroy(RemoveDeviceTokenRequest $request): JsonResponse
    {
        return $this->response($this->removeDeviceTokenService->execute($request->validated()));
    }
}
