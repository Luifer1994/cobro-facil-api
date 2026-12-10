<?php

namespace App\Http\Modules\Push\Models;

use App\Http\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un celular donde un usuario del negocio recibe notificaciones (token de Firebase). */
class DeviceToken extends Model
{
    use HasUuids;

    protected $table = 'device_tokens';

    protected $fillable = ['user_id', 'token', 'platform', 'last_seen_at'];

    protected $casts = ['last_seen_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
