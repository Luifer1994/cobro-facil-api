<?php

namespace App\Http\Modules\Clients\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\Users\Models\User;
use App\Traits\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cliente del negocio. No pertenece a una ruta: está en las rutas donde tenga créditos. */
class Client extends BaseModel
{
    use Syncable;

    /** Fotos opcionales del cliente: se guardan en el bucket como `{campo}_url`. */
    public const PHOTOS = ['photo', 'document_photo', 'house_photo', 'business_photo'];

    public const PHOTO_MAX_WIDTH = 1200;

    public const PHOTO_QUALITY = 75;

    public const BUCKET_FOLDER = 'clients';

    protected $table = 'clients';

    protected $fillable = [
        'id',
        'document_number',
        'name',
        'phone',
        'occupation',
        'address',
        'neighborhood',
        'reference_name',
        'reference_phone',
        'latitude',
        'longitude',
        'location_accuracy',
        'pay_score',
        'on_time_pct',
        'max_days_late',
        'overdue_installments',
        'photo_url',
        'document_photo_url',
        'house_photo_url',
        'business_photo_url',
        'is_blocked',
        'created_by',
    ];

    protected $casts = [
        'on_time_pct' => 'integer',
        'max_days_late' => 'integer',
        'overdue_installments' => 'integer',
        'scored_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
        'location_accuracy' => 'integer',
        'is_blocked' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
