<?php

namespace App\Http\Modules\Tenants\Models;

use App\Support\AuditTrail;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use Auditable, HasDatabase, HasUuids;

    protected $connection = 'central';

    protected $fillable = [
        'id',
        'name',
        'slug',
        'document_type',
        'document_number',
        'email',
        'phone',
        'country',
        'currency',
        'timezone',
        'is_active',
    ];

    protected $attributes = ['country' => 'CO', 'currency' => 'COP', 'timezone' => 'America/Bogota'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function getCustomColumns(): array
    {
        return ['id', 'name', 'slug', 'document_type', 'document_number', 'email', 'phone', 'country', 'currency', 'timezone', 'is_active'];
    }

    public function userLogins(): HasMany
    {
        return $this->hasMany(TenantUserLogin::class, 'tenant_id');
    }

    public function toLimitedArray(): array
    {
        return [
            'id' => $this->getTenantKey(),
            'name' => $this->name,
            'slug' => $this->slug,
            'country' => $this->country,
            'currency' => $this->currency,
            'timezone' => $this->timezone,
            'is_active' => (bool) $this->is_active,
        ];
    }

    /** Bitácora de la plataforma: registrar un negocio, cambiar sus datos o suspenderlo. */
    public function auditEvent(string $event): ?array
    {
        if ($event === 'created') {
            return ['category' => 'config', 'action' => 'tenant.created', 'summary' => "registró el negocio {$this->name}", 'detail' => implode(' · ', array_filter([$this->document_number, $this->email]))];
        }
        $changes = AuditTrail::diff($this, ['name' => 'Nombre', 'document_number' => 'Documento', 'email' => 'Correo', 'phone' => 'Teléfono', 'country' => 'País', 'currency' => 'Moneda', 'timezone' => 'Zona horaria', 'is_active' => 'Activo'], [
            'is_active' => fn ($value) => AuditTrail::yesNo($value),
        ]);

        return $changes ? ['category' => 'config', 'action' => 'tenant.updated', 'summary' => "cambió el negocio {$this->name}", 'detail' => AuditTrail::describe($changes), 'changes' => $changes] : null;
    }
}
