<?php

namespace App\Http\Modules\Loans\Resources;

use App\Http\Modules\Loans\Models\Loan;
use App\Support\BusinessDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `state` es la palabra que ve el usuario (las claves de loanStatus.js en la app):
 * por-aprobar · rechazado · renovado · pagado · y para los activos al-dia | atrasado | mora según las cuotas vencidas.
 */
class LoanResource extends JsonResource
{
    private const STATES = [
        Loan::STATUS_PENDING => 'por-aprobar',
        Loan::STATUS_REJECTED => 'rechazado',
        Loan::STATUS_RENEWED => 'renovado',
        Loan::STATUS_PAID => 'pagado',
    ];

    public function __construct($resource, private int $overdueAfter = 3, private bool $withInstallments = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $today = BusinessDate::today();
        $status = $this->statusOn($today, $this->overdueAfter);

        return [
            'id' => $this->id,
            'code' => $this->code(),
            'number' => $this->number,
            'status' => $this->status,
            'state' => self::STATES[$this->status] ?? $status['state'],
            'type' => $this->type,
            'client' => $this->whenLoaded('client', fn () => [
                'id' => $this->client->id,
                'name' => $this->client->name,
                'document_number' => $this->client->document_number,
                'phone' => $this->client->phone,
                'photo_url' => $this->client->photo_url,
                'address' => $this->client->address,
                'neighborhood' => $this->client->neighborhood,
                'pay_score' => $this->client->pay_score,
                'on_time_pct' => $this->client->on_time_pct,
            ]),
            'route' => $this->whenLoaded('route', fn () => ['id' => $this->route->id, 'name' => $this->route->name, 'color' => $this->route->color]),
            'amount' => $this->amount,
            'interest_rate' => $this->interest_rate,
            'total' => $this->total,
            'interest' => $this->total - $this->amount,
            'installment_amount' => $this->installment_amount,
            'installments_count' => $this->installments_count,
            'frequency' => $this->frequency,
            'every_days' => $this->every_days,
            'off_days' => $this->off_days,
            'skip_holidays' => $this->skip_holidays,
            'rounding' => $this->rounding,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'delivered_amount' => $this->delivered_amount,
            'renewal_balance' => $this->renewal_balance,
            'charges_total' => $this->charges_total,
            'charges' => $this->whenLoaded('charges', fn () => $this->charges->map(fn ($charge) => [
                'name' => $charge->name,
                'type' => $charge->type,
                'value' => $charge->value,
                'amount' => $charge->amount,
            ])->values()),
            'disbursements' => $this->whenLoaded('disbursements', fn () => $this->disbursements->map(fn ($part) => [
                'payment_method_id' => $part->payment_method_id,
                'method' => $part->paymentMethod?->name,
                'is_system' => (bool) $part->paymentMethod?->is_system,
                'amount' => $part->amount,
            ])->values()),
            'created_by' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'reviewed_by' => $this->whenLoaded('reviewer', fn () => $this->reviewer?->name),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'rejection_reason' => $this->rejection_reason,
            'renewed_from' => $this->whenLoaded('renewedFrom', fn () => $this->renewedFrom ? ['id' => $this->renewedFrom->id, 'code' => $this->renewedFrom->code()] : null),
            'renewal' => $this->whenLoaded('renewal', fn () => $this->renewal ? ['id' => $this->renewal->id, 'code' => $this->renewal->code()] : null),
            'balance' => $status['balance'],
            'paid' => $status['paid'],
            'overdue' => $status['overdue'],
            'overdue_count' => $status['overdue_count'],
            'due_today' => $status['due_today'],
            'to_collect_today' => $status['to_collect_today'],
            'days_late' => $status['days_late'],
            'paid_installments' => $this->installments->filter(fn ($installment) => $installment->paid >= $installment->amount)->count(),
            'installments' => $this->when($this->withInstallments, fn () => $this->installments->map(fn ($installment) => [
                'number' => $installment->number,
                'due_date' => $installment->due_date->toDateString(),
                'amount' => $installment->amount,
                'paid' => $installment->paid,
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
