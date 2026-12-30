<?php

namespace App\Http\Modules\Payments\Resources;

use App\Support\BusinessDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un pago. Con `receipt` trae lo del recibo: negocio, cuotas que cubrió (y si estaban atrasadas), saldo, cuotas pagadas
 * y la próxima fecha (necesita `loan.installments` cargado).
 */
class PaymentResource extends JsonResource
{
    public function __construct($resource, private bool $receipt = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $day = $this->recorded_at?->setTimezone(BusinessDate::timezone())->toDateString();

        return [
            'id' => $this->id,
            'group_id' => $this->group_id,
            'receipt' => $this->receipt(),
            'status' => $this->status,
            'amount' => $this->amount,
            'method' => $this->whenLoaded('paymentMethod', fn () => [
                'id' => $this->paymentMethod->id,
                'name' => $this->paymentMethod->name,
                'is_system' => (bool) $this->paymentMethod->is_system,
            ]),
            'client' => $this->whenLoaded('client', fn () => [
                'id' => $this->client->id,
                'name' => $this->client->name,
                'document_number' => $this->client->document_number,
                'phone' => $this->client->phone,
            ]),
            'loan' => $this->whenLoaded('loan', fn () => [
                'id' => $this->loan->id,
                'code' => $this->loan->code(),
                'installments_count' => $this->loan->installments_count,
            ]),
            'allocations' => $this->whenLoaded('allocations', fn () => $this->allocations
                ->sortBy(fn ($allocation) => $allocation->installment?->number)
                ->map(fn ($allocation) => [
                    'number' => $allocation->installment?->number,
                    'amount' => $allocation->amount,
                    'late' => $allocation->installment?->due_date && $day ? $allocation->installment->due_date->toDateString() < $day : false,
                ])->values()),
            'evidence_url' => $this->evidence_url,
            'distance_meters' => $this->distance_meters,
            'note' => $this->note,
            'collected_by' => $this->whenLoaded('collector', fn () => $this->collector?->name),
            'recorded_at' => $this->recorded_at?->toIso8601String(),
            'voided_by' => $this->whenLoaded('voider', fn () => $this->voider?->name),
            'voided_at' => $this->voided_at?->toIso8601String(),
            'void_reason' => $this->void_reason,
            ...$this->receipt ? $this->receiptData() : [],
        ];
    }

    private function receiptData(): array
    {
        $installments = $this->loan->installments;
        $next = $installments->sortBy('number')->first(fn ($installment) => $installment->paid < $installment->amount);
        $tenant = tenant();

        return [
            'business' => [
                'name' => $tenant?->name,
                'document_type' => $tenant?->document_type,
                'document_number' => $tenant?->document_number,
            ],
            'balance' => (int) $installments->sum(fn ($installment) => $installment->amount - $installment->paid),
            'paid_installments' => $installments->filter(fn ($installment) => $installment->paid >= $installment->amount)->count(),
            'next_due_date' => $next?->due_date?->toDateString(),
            'next_due_amount' => $next ? $next->amount - $next->paid : 0,
        ];
    }
}
