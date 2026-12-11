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
            // cash · business (del negocio) · personal (cuenta de una persona: su saldo es parte de su caja).
            'kind' => $this->is_system ? 'cash' : ($this->owner_id ? 'personal' : 'business'),
            'owner_id' => $this->owner_id,
            'owner' => $this->whenLoaded('owner', fn () => $this->owner?->name),
            'user_ids' => $this->whenLoaded('users', fn () => $this->users->pluck('id')->values()),
            'users' => $this->whenLoaded('users', fn () => $this->users->map(fn ($user) => ['id' => $user->id, 'name' => $user->name])->values()),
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
