<?php

namespace App\Http\Modules\Expenses\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use App\Http\Modules\Users\Models\User;
use App\Support\Money;
use App\Traits\Auditable;
use App\Traits\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Un gasto de la ruta (sale de lo cobrado en la liquidación). valid · voided. El id lo puede poner el celular. */
class Expense extends BaseModel
{
    use Auditable, Syncable;

    public const STATUS_VALID = 'valid';

    public const STATUS_VOIDED = 'voided';

    public const BUCKET_FOLDER = 'expenses';

    public const EVIDENCE_MAX_WIDTH = 1200;

    public const EVIDENCE_QUALITY = 70;

    protected $table = 'expenses';

    protected $fillable = [
        'id', 'collection_route_id', 'expense_category_id', 'amount', 'note', 'evidence_url', 'latitude', 'longitude',
        'spent_by', 'recorded_at', 'status', 'voided_by', 'voided_at', 'void_reason',
    ];

    protected $casts = [
        'amount' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'recorded_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(CollectionRoute::class, 'collection_route_id');
    }

    public function spender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'spent_by');
    }

    /** Con qué se pagó (uno o varios medios). */
    public function payments(): HasMany
    {
        return $this->hasMany(ExpensePayment::class);
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /** Bitácora: registrar y anular un gasto. */
    public function auditEvent(string $event): ?array
    {
        $what = fn () => implode(' · ', array_filter([$this->category?->name, $this->note]));
        if ($event === 'created' && $this->status === self::STATUS_VALID) {
            return ['category' => 'expenses', 'action' => 'expense.created', 'summary' => 'registró un gasto de '.Money::format($this->amount), 'detail' => $what(), 'route_id' => $this->collection_route_id, 'occurred_at' => $this->recorded_at];
        }
        if ($event === 'updated' && $this->wasChanged('status') && $this->status === self::STATUS_VOIDED) {
            return ['category' => 'voids', 'action' => 'expense.voided', 'summary' => 'anuló un gasto de '.Money::format($this->amount), 'detail' => implode(' · ', array_filter(['Motivo: '.($this->void_reason ?: 'sin motivo'), $what()])), 'route_id' => $this->collection_route_id];
        }

        return null;
    }
}
