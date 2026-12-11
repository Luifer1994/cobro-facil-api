<?php

namespace App\Http\Modules\Audit\Resources;

use App\Http\Modules\Audit\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => $this->user_id ? ['id' => $this->user_id, 'name' => $this->user_name] : null,
            'category' => $this->category,
            'category_label' => AuditLog::CATEGORIES[$this->category] ?? $this->category,
            'action' => $this->action,
            'summary' => $this->summary,
            'detail' => $this->detail,
            'subject' => $this->subject_id ? ['type' => $this->subject_type, 'id' => $this->subject_id] : null,
            'route_id' => $this->collection_route_id,
            'changes' => $this->changes,
            'via' => $this->via,
            'occurred_at' => $this->occurred_at?->toIso8601String(),
            'received_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
