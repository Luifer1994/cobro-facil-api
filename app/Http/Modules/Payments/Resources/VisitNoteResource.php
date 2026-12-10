<?php

namespace App\Http\Modules\Payments\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VisitNoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'text' => $this->text, 'uses' => $this->uses, 'is_active' => (bool) $this->is_active];
    }
}
