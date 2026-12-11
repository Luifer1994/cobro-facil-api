<?php

namespace App\Http\Modules\Clients\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'document_number' => $this->document_number,
            'name' => $this->name,
            'phone' => $this->phone,
            'occupation' => $this->occupation,
            'address' => $this->address,
            'neighborhood' => $this->neighborhood,
            'reference_name' => $this->reference_name,
            'reference_phone' => $this->reference_phone,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'location_accuracy' => $this->location_accuracy,
            'photo_url' => $this->photo_url,
            'document_photo_url' => $this->document_photo_url,
            'house_photo_url' => $this->house_photo_url,
            'business_photo_url' => $this->business_photo_url,
            'is_blocked' => (bool) $this->is_blocked,
            // Cómo paga (App\Support\PayScore): A · B · C · D o null si aún no le vence ninguna cuota.
            'pay_score' => $this->pay_score,
            'on_time_pct' => $this->on_time_pct,
            'max_days_late' => (int) $this->max_days_late,
            'overdue_installments' => (int) $this->overdue_installments,
            'created_at' => $this->created_at?->toIso8601String(),
            'created_by' => $this->whenLoaded('creator', fn () => $this->creator?->name),
        ];
    }
}
