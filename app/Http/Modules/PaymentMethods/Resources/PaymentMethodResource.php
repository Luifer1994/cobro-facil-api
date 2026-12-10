<?php

namespace App\Http\Modules\PaymentMethods\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentMethodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_system' => (bool) $this->is_system,
            'account_number' => $this->account_number,
            'account_holder' => $this->account_holder,
            'logo_url' => $this->logo_url,
            'qr_url' => $this->qr_url,
            'qr_uploaded_at' => $this->qr_uploaded_at?->toIso8601String(),
            'require_proof' => (bool) $this->require_proof,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
