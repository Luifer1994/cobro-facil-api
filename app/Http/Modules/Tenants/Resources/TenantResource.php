<?php

namespace App\Http\Modules\Tenants\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getTenantKey(),
            'name' => $this->name,
            'slug' => $this->slug,
            'document_type' => $this->document_type,
            'document_number' => $this->document_number,
            'email' => $this->email,
            'phone' => $this->phone,
            'country' => $this->country,
            'currency' => $this->currency,
            'timezone' => $this->timezone,
            'is_active' => (bool) $this->is_active,
            'users_count' => (int) ($this->users_count ?? 0),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
