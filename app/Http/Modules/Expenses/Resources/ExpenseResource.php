<?php

namespace App\Http\Modules\Expenses\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Un gasto. Lo usan el API y el pull del celular (con los ids crudos para la copia local). */
class ExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'collection_route_id' => $this->collection_route_id,
            'expense_category_id' => $this->expense_category_id,
            'category' => $this->whenLoaded('category', fn () => ['id' => $this->category->id, 'name' => $this->category->name, 'icon' => $this->category->icon]),
            'amount' => $this->amount,
            'note' => $this->note,
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($part) => [
                'payment_method_id' => $part->payment_method_id,
                'method' => $part->paymentMethod?->name,
                'is_system' => (bool) $part->paymentMethod?->is_system,
                'logo_url' => $part->paymentMethod?->logo_url,
                'amount' => $part->amount,
            ])->values()),
            'evidence_url' => $this->evidence_url,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'status' => $this->status,
            'spent_by_id' => $this->spent_by,
            'spent_by' => $this->whenLoaded('spender', fn () => $this->spender?->name),
            'recorded_at' => $this->recorded_at?->toIso8601String(),
            'voided_by' => $this->whenLoaded('voider', fn () => $this->voider?->name),
            'voided_at' => $this->voided_at?->toIso8601String(),
            'void_reason' => $this->void_reason,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
