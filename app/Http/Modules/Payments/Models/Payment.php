<?php

namespace App\Http\Modules\Payments\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use App\Http\Modules\Users\Models\User;
use App\Support\Money;
use App\Traits\Auditable;
use App\Traits\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Un pago de un crédito. valid · voided (anulado: se devolvió a las cuotas lo que había abonado). */
class Payment extends BaseModel
{
    use Auditable, Syncable;

    public const STATUS_VALID = 'valid';

    public const STATUS_VOIDED = 'voided';

    public const BUCKET_FOLDER = 'payments';

    public const EVIDENCE_MAX_WIDTH = 1200;

    public const EVIDENCE_QUALITY = 70;

    protected $table = 'payments';

    protected $fillable = [
        'id', 'group_id',
        'loan_id',
        'client_id',
        'collection_route_id',
        'payment_method_id',
        'amount',
        'status',
        'evidence_url',
        'latitude',
        'longitude',
        'location_accuracy',
        'distance_meters',
        'note',
        'collected_by',
        'recorded_at',
        'voided_by',
        'voided_at',
        'void_reason',
    ];

    protected $casts = [
        'number' => 'integer',
        'amount' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'location_accuracy' => 'integer',
        'distance_meters' => 'integer',
        'recorded_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    public function receipt(): string
    {
        return 'R-'.str_pad((string) $this->number, 6, '0', STR_PAD_LEFT);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /** Bitácora: cobrar y anular (con motivo). */
    public function auditEvent(string $event): ?array
    {
        $who = fn () => implode(' · ', array_filter([$this->client?->name, $this->loan?->code(), $this->paymentMethod?->name]));
        if ($event === 'created' && $this->status === self::STATUS_VALID) {
            return ['category' => 'payments', 'action' => 'payment.created', 'summary' => 'registró un pago de '.Money::format($this->amount), 'detail' => $who(), 'route_id' => $this->collection_route_id, 'occurred_at' => $this->recorded_at];
        }
        if ($event === 'updated' && $this->wasChanged('status') && $this->status === self::STATUS_VOIDED) {
            return ['category' => 'voids', 'action' => 'payment.voided', 'summary' => 'anuló un pago de '.Money::format($this->amount), 'detail' => implode(' · ', array_filter(['Motivo: '.($this->void_reason ?: 'sin motivo'), $who()])), 'route_id' => $this->collection_route_id];
        }

        return null;
    }
}
