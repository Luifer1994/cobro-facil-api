<?php

namespace App\Http\Modules\Users\Models;

use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use App\Support\AuditTrail;
use App\Support\Country;
use App\Support\Money;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use Auditable, HasRoles, HasUuids, Notifiable;

    /** Solo existen en la base de un negocio: lo que necesita quien cobra. */
    public const COLLECTOR_FIELDS = ['loan_limit', 'can_change_interest', 'require_payment_photo'];

    protected $table = 'users';

    protected $guard_name = 'api';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'document_number',
        'password',
        'is_active',
        'loan_limit',
        'can_change_interest',
        'require_payment_photo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password' => 'hashed',
            'is_hidden' => 'boolean',
            'email_verified_at' => 'datetime',
            'loan_limit' => 'integer',
            'can_change_interest' => 'boolean',
            'require_payment_photo' => 'boolean',
        ];
    }

    /** Rutas que puede cobrar (solo en un negocio). */
    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(CollectionRoute::class, 'collection_route_user');
    }

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'tenant_id' => tenancy()->initialized ? tenancy()->tenant->getTenantKey() : null,
        ];
    }

    /** Bitácora: crear un usuario y cambiar sus datos, topes o activarlo. El rol y las rutas los cuenta el servicio. */
    public function auditEvent(string $event): ?array
    {
        // El dueño de la plataforma no deja rastro en la bitácora de un negocio.
        if ($this->is_hidden) {
            return null;
        }
        if ($event === 'created') {
            return ['category' => 'users', 'action' => 'user.created', 'summary' => "creó el usuario {$this->name}", 'detail' => implode(' · ', array_filter([$this->phone, $this->email]))];
        }
        $changes = AuditTrail::diff($this, [
            'name' => 'Nombre', 'phone' => 'Celular', 'email' => 'Correo', 'document_number' => ucfirst(Country::current()->documentName()), 'is_active' => 'Activo',
            'loan_limit' => 'Presta sin aprobación hasta', 'can_change_interest' => 'Cambia el interés', 'require_payment_photo' => 'Foto al cobrar',
        ], [
            'is_active' => fn ($value) => AuditTrail::yesNo($value),
            'loan_limit' => fn ($value) => $value === null ? 'sin tope' : Money::format((int) $value),
            'can_change_interest' => fn ($value) => AuditTrail::yesNo($value),
            'require_payment_photo' => fn ($value) => AuditTrail::yesNo($value),
        ]);
        if ($this->wasChanged('password')) {
            $changes['password'] = ['label' => 'Contraseña', 'from' => '••••', 'to' => 'cambiada'];
        }

        return $changes ? ['category' => 'users', 'action' => 'user.updated', 'summary' => "cambió el usuario {$this->name}", 'detail' => AuditTrail::describe($changes), 'changes' => $changes] : null;
    }
}
