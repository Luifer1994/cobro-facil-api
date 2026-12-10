<?php

namespace App\Http\Modules\Loans\Models;

use App\Http\Bases\BaseModel;
use App\Traits\Syncable;
use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use App\Http\Modules\Users\Models\User;
use App\Support\LoanCalculator;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Crédito de cuota fija. Es de una ruta (la activa de quien lo entrega) y de un cliente.
 * pending: espera aprobación porque pasa el tope de quien presta · active · paid · renewed · rejected.
 */
class Loan extends BaseModel
{
    use Syncable;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAID = 'paid';

    public const STATUS_RENEWED = 'renewed';

    public const STATUS_REJECTED = 'rejected';

    /** Los que todavía cuentan como dinero en la calle de la ruta. */
    public const OPEN_STATUSES = [self::STATUS_PENDING, self::STATUS_ACTIVE];

    /** Los que de verdad se entregaron: sus cargos ya se cobraron. */
    public const DELIVERED_STATUSES = [self::STATUS_ACTIVE, self::STATUS_PAID, self::STATUS_RENEWED];

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_ACTIVE, self::STATUS_PAID, self::STATUS_RENEWED, self::STATUS_REJECTED];

    protected $table = 'loans';

    protected $fillable = [
        'id',
        'client_id',
        'collection_route_id',
        'status',
        'type',
        'amount',
        'interest_rate',
        'total',
        'installment_amount',
        'installments_count',
        'frequency',
        'every_days',
        'off_days',
        'skip_holidays',
        'rounding',
        'start_date',
        'end_date',
        'charges_total',
        'renewed_from_id',
        'renewal_balance',
        'delivered_amount',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'closed_at',
    ];

    protected $casts = [
        'number' => 'integer',
        'amount' => 'integer',
        'interest_rate' => 'float',
        'total' => 'integer',
        'installment_amount' => 'integer',
        'installments_count' => 'integer',
        'every_days' => 'integer',
        'off_days' => 'array',
        'skip_holidays' => 'boolean',
        'rounding' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'renewal_balance' => 'integer',
        'delivered_amount' => 'integer',
        'charges_total' => 'integer',
        'reviewed_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function code(): string
    {
        return 'CR-'.str_pad((string) $this->number, 4, '0', STR_PAD_LEFT);
    }

    /** Saldo, vencido y estado a una fecha, con las cuotas cargadas (LoanCalculator::status). */
    public function statusOn(string $today, int $overdueAfter = 3): array
    {
        $rows = $this->installments->map(fn (LoanInstallment $installment) => [
            'due_date' => $installment->due_date->toDateString(),
            'amount' => $installment->amount,
            'paid' => $installment->paid,
        ]);

        return LoanCalculator::status($rows, $today, $overdueAfter);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(CollectionRoute::class, 'collection_route_id');
    }

    public function charges(): HasMany
    {
        return $this->hasMany(LoanCharge::class);
    }

    public function disbursements(): HasMany
    {
        return $this->hasMany(LoanDisbursement::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'renewed_from_id');
    }

    public function renewal(): HasOne
    {
        return $this->hasOne(self::class, 'renewed_from_id')->where('status', '!=', self::STATUS_REJECTED);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(LoanInstallment::class)->orderBy('number');
    }
}
