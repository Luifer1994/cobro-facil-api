<?php

namespace App\Http\Modules\Payments\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Users\Models\User;
use App\Traits\Auditable;
use App\Traits\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Visita sin pago ("no pagó") con su motivo. */
class CollectionVisit extends BaseModel
{
    use Auditable, Syncable;

    public const REASONS = [
        'no_money' => 'No tenía plata',
        'not_home' => 'No estaba en la casa',
        'tomorrow' => 'Dice que pasa mañana',
        'refused' => 'Se niega a pagar',
        'other' => 'Otro motivo',
    ];

    protected $table = 'collection_visits';

    protected $fillable = [
        'id',
        'loan_id',
        'client_id',
        'collection_route_id',
        'reason',
        'note',
        'latitude',
        'longitude',
        'distance_meters',
        'visited_by',
        'recorded_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'distance_meters' => 'integer',
        'recorded_at' => 'datetime',
    ];

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'visited_by');
    }

    /** Bitácora: la visita en que no pagó, con el motivo. */
    public function auditEvent(string $event): ?array
    {
        if ($event !== 'created') {
            return null;
        }
        $loan = $this->loan_id ? Loan::query()->with('client:id,name')->find($this->loan_id) : null;

        return [
            'category' => 'payments',
            'action' => 'payment.no_pay',
            'subject_type' => 'loans',
            'subject_id' => $this->loan_id,
            'summary' => 'marcó que no pagó',
            'detail' => implode(' · ', array_filter([$loan?->client?->name, $loan?->code(), self::REASONS[$this->reason] ?? $this->reason, $this->note ? '"'.$this->note.'"' : null])),
            'route_id' => $this->collection_route_id,
            'occurred_at' => $this->recorded_at,
        ];
    }
}
