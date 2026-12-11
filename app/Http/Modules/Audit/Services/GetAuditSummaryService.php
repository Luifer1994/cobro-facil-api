<?php

namespace App\Http\Modules\Audit\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Audit\Models\AuditLog;
use App\Http\Modules\Audit\Repositories\AuditLogRepository;
use App\Support\BusinessDate;
use App\Support\Result;

/** Para los filtros de la bitácora: cuántos hay por categoría (con los demás filtros), cuántos hoy y quiénes aparecen. */
class GetAuditSummaryService extends BaseService
{
    public function __construct(private AuditLogRepository $auditLogRepository) {}

    public function execute(array $data): Result
    {
        try {
            $counts = $this->auditLogRepository->countByCategory($data);
            $today = BusinessDate::today();

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: [
                'total' => (int) $counts->sum(),
                'today' => (int) $this->auditLogRepository->countByCategory(['from' => $today, 'to' => $today])->sum(),
                'categories' => collect(AuditLog::CATEGORIES)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'total' => $counts[$key] ?? 0])->values(),
                'people' => $this->auditLogRepository->people()->map(fn ($row) => ['id' => $row->user_id, 'name' => $row->user_name, 'total' => (int) $row->total])->values(),
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
