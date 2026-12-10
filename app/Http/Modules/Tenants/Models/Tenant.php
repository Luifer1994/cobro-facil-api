<?php

namespace App\Http\Modules\Tenants\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasUuids;

    protected $connection = 'central';

    protected $fillable = [
        'id',
        'name',
        'slug',
        'document_type',
        'document_number',
        'email',
        'phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function getCustomColumns(): array
    {
        return ['id', 'name', 'slug', 'document_type', 'document_number', 'email', 'phone', 'is_active'];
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
            'is_active' => (bool) $this->is_active,
        ];
    }
}
