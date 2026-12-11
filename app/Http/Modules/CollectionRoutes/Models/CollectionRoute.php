<?php

namespace App\Http\Modules\CollectionRoutes\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\Users\Models\User;
use App\Support\AuditTrail;
use App\Support\Money;
use App\Traits\Auditable;
use App\Traits\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CollectionRoute extends BaseModel
{
    use Auditable, Syncable;

    /** Color en el mapa: la app los traduce a sus tokens (--route-*). */
    public const COLORS = ['emerald', 'gold', 'blue', 'red', 'purple'];

    protected $table = 'collection_routes';

    protected $fillable = [
        'name',
        'color',
        'max_loan_amount',
        'max_portfolio',
        'is_active',
    ];

    protected $casts = [
        'max_loan_amount' => 'integer',
        'max_portfolio' => 'integer',
        'is_active' => 'boolean',
    ];

    /** Quiénes la cobran. */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'collection_route_user');
    }

    /** Bitácora: crear una ruta y cambiar sus topes o activarla. Los cobradores los cuenta el servicio. */
    public function auditEvent(string $event): ?array
    {
        if ($event === 'created') {
            return ['category' => 'config', 'action' => 'route.created', 'summary' => "creó la ruta {$this->name}", 'detail' => 'Tope por crédito '.($this->max_loan_amount ? Money::format($this->max_loan_amount) : 'sin tope').' · en la calle '.($this->max_portfolio ? Money::format($this->max_portfolio) : 'sin tope'), 'route_id' => $this->id];
        }
        $money = fn ($value) => $value ? Money::format((int) $value) : 'sin tope';
        $changes = AuditTrail::diff($this, ['name' => 'Nombre', 'color' => 'Color', 'max_loan_amount' => 'Tope por crédito', 'max_portfolio' => 'Tope en la calle', 'is_active' => 'Activa'], [
            'max_loan_amount' => $money, 'max_portfolio' => $money, 'is_active' => fn ($value) => AuditTrail::yesNo($value),
        ]);

        return $changes ? ['category' => 'config', 'action' => 'route.updated', 'summary' => "cambió la ruta {$this->name}", 'detail' => AuditTrail::describe($changes), 'changes' => $changes, 'route_id' => $this->id] : null;
    }
}
