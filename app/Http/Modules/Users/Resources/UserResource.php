<?php

namespace App\Http\Modules\Users\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'document_number' => $this->document_number,
            'is_active' => (bool) $this->is_active,
            'roles' => $this->roles->map(fn ($role) => [
                'id' => $role->id,
                'name' => $role->name,
            ])->values(),
            $this->mergeWhen(tenancy()->initialized, fn () => [
                'daily_base' => $this->daily_base,
                'loan_limit' => $this->loan_limit,
                'can_change_interest' => (bool) $this->can_change_interest,
                'require_payment_photo' => (bool) $this->require_payment_photo,
                'routes' => $this->whenLoaded('routes', fn () => $this->routes->map(fn ($route) => [
                    'id' => $route->id,
                    'name' => $route->name,
                    'color' => $route->color,
                ])->values()),
            ]),
        ];
    }
}
