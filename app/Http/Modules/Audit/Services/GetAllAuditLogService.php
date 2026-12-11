<?php

namespace App\Http\Modules\Audit\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Audit\Repositories\AuditLogRepository;
use App\Http\Modules\Audit\Resources\AuditLogResource;
use App\Support\Result;

/** La bitácora por páginas con sus filtros. Solo lectura: nada se edita ni se borra. */
class GetAllAuditLogService extends BaseService
{
    public function __construct(private AuditLogRepository $auditLogRepository) {}

    public function execute(array $data): Result
    {
        try {
            $page = $this->auditLogRepository->getAll($data, (int) ($data['limit'] ?? 20));
            $page->setCollection($page->getCollection()->map(fn ($row) => (new AuditLogResource($row))->resolve()));

            return Result::success(data: $page, message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
