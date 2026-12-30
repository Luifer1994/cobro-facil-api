<?php

namespace App\Http\Modules\Clients\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\Users\Models\User;
use App\Support\AuditTrail;
use App\Support\Country;
use App\Traits\Auditable;
use App\Traits\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cliente del negocio. No pertenece a una ruta: está en las rutas donde tenga créditos. */
class Client extends BaseModel
{
    use Auditable, Syncable;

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

    /** Bitácora: registrar, editar (qué datos), marcar la casa y bloquear. El puntaje que se recalcula solo no se cuenta. */
    public function auditEvent(string $event): ?array
    {
        if ($event === 'created') {
            return ['category' => 'clients', 'action' => 'client.created', 'summary' => "registró al cliente {$this->name}", 'detail' => implode(' · ', array_filter(['CC '.$this->document_number, $this->neighborhood, $this->occupation]))];
        }
        if ($this->wasChanged('is_blocked')) {
            return ['category' => 'clients', 'action' => $this->is_blocked ? 'client.blocked' : 'client.unblocked', 'summary' => ($this->is_blocked ? 'bloqueó' : 'desbloqueó')." al cliente {$this->name}", 'detail' => $this->is_blocked ? 'No se le puede prestar en ninguna ruta' : null];
        }
        if ($this->wasChanged('latitude') && $this->getOriginal('latitude') === null) {
            return ['category' => 'clients', 'action' => 'client.located', 'summary' => "marcó la casa de {$this->name}", 'detail' => $this->address];
        }
        $changes = AuditTrail::diff($this, [
            'name' => 'Nombre', 'document_number' => ucfirst(Country::current()->documentName()), 'phone' => 'Celular', 'occupation' => 'Oficio', 'address' => 'Dirección',
            'neighborhood' => 'Barrio', 'reference_name' => 'Referencia', 'reference_phone' => 'Celular de la referencia', 'latitude' => 'Ubicación de la casa',
            'photo_url' => 'Foto', 'document_photo_url' => 'Foto '.Country::current()->documentName('del'), 'house_photo_url' => 'Foto de la casa', 'business_photo_url' => 'Foto del negocio',
        ], [
            'latitude' => fn ($value) => $value === null ? 'sin pin' : 'movida',
            'photo_url' => fn ($value) => $value ? 'nueva' : '—', 'document_photo_url' => fn ($value) => $value ? 'nueva' : '—',
            'house_photo_url' => fn ($value) => $value ? 'nueva' : '—', 'business_photo_url' => fn ($value) => $value ? 'nueva' : '—',
        ]);

        return $changes ? ['category' => 'clients', 'action' => 'client.updated', 'summary' => "editó al cliente {$this->name}", 'detail' => implode(', ', array_column($changes, 'label')), 'changes' => $changes] : null;
    }
}
