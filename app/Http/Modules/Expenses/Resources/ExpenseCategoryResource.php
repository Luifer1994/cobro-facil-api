<?php

namespace App\Http\Modules\Expenses\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'icon' => $this->icon,
            'daily_cap' => $this->daily_cap,
            'requires_photo' => (bool) $this->requires_photo,
            'is_active' => (bool) $this->is_active,
            'sort' => $this->sort,
        ];
    }
}
