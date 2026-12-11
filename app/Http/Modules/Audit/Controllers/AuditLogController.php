<?php

namespace App\Http\Modules\Audit\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Audit\Requests\GetAllAuditLogRequest;
use App\Http\Modules\Audit\Services\GetAllAuditLogService;
use App\Http\Modules\Audit\Services\GetAuditSummaryService;
use Illuminate\Http\JsonResponse;

class AuditLogController extends BaseController
{
    public function __construct(
        protected GetAllAuditLogService $getAllAuditLogService,
        protected GetAuditSummaryService $getAuditSummaryService,
    ) {}

    public function getAll(GetAllAuditLogRequest $request): JsonResponse
    {
        return $this->response($this->getAllAuditLogService->execute($request->validated()));
    }

    public function summary(GetAllAuditLogRequest $request): JsonResponse
    {
        return $this->response($this->getAuditSummaryService->execute($request->validated()));
    }
}
