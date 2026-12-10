<?php

namespace App\Http\Modules\Sync\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Sync\Requests\GetLivePositionsRequest;
use App\Http\Modules\Sync\Requests\PullSyncRequest;
use App\Http\Modules\Sync\Requests\PushSyncRequest;
use App\Http\Modules\Sync\Requests\RecordPositionsRequest;
use App\Http\Modules\Sync\Services\GetLivePositionsService;
use App\Http\Modules\Sync\Services\GetTrailService;
use App\Http\Modules\Sync\Services\PingSyncService;
use App\Http\Modules\Sync\Services\PullChangesService;
use App\Http\Modules\Sync\Services\PushCommandsService;
use App\Http\Modules\Sync\Services\RecordPositionsService;
use Illuminate\Http\JsonResponse;

class SyncController extends BaseController
{
    public function __construct(
        protected PingSyncService $pingSyncService,
        protected PullChangesService $pullChangesService,
        protected PushCommandsService $pushCommandsService,
        protected RecordPositionsService $recordPositionsService,
        protected GetLivePositionsService $getLivePositionsService,
        protected GetTrailService $getTrailService,
    ) {}

    public function ping(): JsonResponse
    {
        return $this->response($this->pingSyncService->execute());
    }

    public function pull(PullSyncRequest $request): JsonResponse
    {
        return $this->response($this->pullChangesService->execute($request->validated()));
    }

    public function push(PushSyncRequest $request): JsonResponse
    {
        return $this->response($this->pushCommandsService->execute($request->validated()['commands'], $request->commandFiles()));
    }

    public function positions(RecordPositionsRequest $request): JsonResponse
    {
        return $this->response($this->recordPositionsService->execute($request->validated()));
    }

    public function live(GetLivePositionsRequest $request): JsonResponse
    {
        return $this->response($this->getLivePositionsService->execute($request->validated()));
    }

    public function trail(GetLivePositionsRequest $request, string $userId): JsonResponse
    {
        return $this->response($this->getTrailService->execute($userId, $request->validated()));
    }
}
