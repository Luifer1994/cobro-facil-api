<?php

namespace App\Http\Modules\Users\Models;

use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasRoles, HasUuids, Notifiable;

    /** Solo existen en la base de un negocio: lo que necesita quien cobra. */
    public const COLLECTOR_FIELDS = ['daily_base', 'loan_limit', 'can_change_interest', 'require_payment_photo'];

    protected $table = 'users';

    protected $guard_name = 'api';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'document_number',
        'password',
        'is_active',
        'daily_base',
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
            'email_verified_at' => 'datetime',
            'daily_base' => 'integer',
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
}
