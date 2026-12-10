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
            'type' => $this->type,
            'name' => $this->name,
            'account_number' => $this->account_number,
            'account_holder' => $this->account_holder,
            'breb_key' => $this->breb_key,
            'has_qr' => (bool) $this->qr_path,
            'qr_uploaded_at' => $this->qr_uploaded_at?->toIso8601String(),
            'require_proof' => (bool) $this->require_proof,
            'is_active' => (bool) $this->is_active,
            'is_cash' => $this->isCash(),
        ];
    }
}
