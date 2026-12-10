<?php

namespace App\Http\Modules\CollectionRoutes\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CollectionRouteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'color' => $this->color,
            'max_loan_amount' => $this->max_loan_amount,
            'max_portfolio' => $this->max_portfolio,
            'is_active' => (bool) $this->is_active,
            'collectors' => $this->whenLoaded('users', fn () => $this->users->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
            ])->values()),
        ];
    }
}
