<?php

namespace App\Http\Modules\Tenants\Models;

use App\Http\Bases\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantUserLogin extends BaseModel
{
    protected $table = 'tenant_user_logins';

    protected $connection = 'central';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'email',
        'phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
