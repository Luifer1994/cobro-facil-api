<?php

namespace App\Http\Modules\PaymentMethods\Models;

use App\Http\Bases\BaseModel;
use App\Http\Modules\Users\Models\User;
use App\Support\AuditTrail;
use App\Traits\Auditable;
use App\Traits\Syncable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Un medio de pago. Tres clases: el efectivo (`is_system`), los del negocio (Nequi del negocio, Bancolombia…: el cliente
 * le paga directo al negocio; `users` limita a quiénes se les muestra, sin nadie es para todos) y las cuentas personales
 * (`owner_id`: p. ej. el Nequi de Jhon, donde le consignan y desde donde presta o paga; su saldo es parte de su caja).
 */
class PaymentMethod extends BaseModel
{
    use Auditable, Syncable;

    public const CASH_NAME = 'Efectivo';

    /** Imágenes que puede llevar un medio: campo del request → ancho máximo y calidad al optimizar. */
    public const IMAGES = [
        'logo' => ['max_width' => 400, 'quality' => 80],
        'qr' => ['max_width' => 1000, 'quality' => 90],
    ];

    public const BUCKET_FOLDER = 'payment-methods';

    protected $table = 'payment_methods';

    protected $fillable = [
        'name',
        'is_system',
        'owner_id',
        'account_number',
        'account_holder',
        'logo_url',
        'logo_uploaded_at',
        'qr_url',
        'qr_uploaded_at',
        'require_proof',
        'is_active',
        'sort',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'logo_uploaded_at' => 'datetime',
        'qr_uploaded_at' => 'datetime',
        'require_proof' => 'boolean',
        'is_active' => 'boolean',
        'sort' => 'integer',
    ];

    /** Dueño de la cuenta personal (null: del negocio o el efectivo). */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** A quiénes se les muestra este medio del negocio al cobrar (sin nadie: a todos). */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'payment_method_user');
    }

    /** ¿La plata de este medio queda en manos de `userId`? (el efectivo o su cuenta personal). */
    public function isHeldBy(string $userId): bool
    {
        return $this->is_system || (string) $this->owner_id === $userId;
    }

    /** Bitácora: agregar, cambiar o apagar un medio de pago (o la cuenta de una persona). */
    public function auditEvent(string $event): ?array
    {
        $kind = $this->owner_id ? 'la cuenta' : 'el medio de pago';
        if ($event === 'created') {
            return ['category' => 'config', 'action' => 'payment_method.created', 'summary' => "agregó {$kind} {$this->name}", 'detail' => implode(' · ', array_filter([$this->account_number, $this->account_holder]))];
        }
        $changes = AuditTrail::diff($this, ['name' => 'Nombre', 'account_number' => 'Número', 'account_holder' => 'A nombre de', 'require_proof' => 'Pide captura', 'is_active' => 'Activo', 'qr_url' => 'QR'], [
            'require_proof' => fn ($value) => AuditTrail::yesNo($value),
            'is_active' => fn ($value) => AuditTrail::yesNo($value),
            'qr_url' => fn ($value) => $value ? 'cargado' : 'sin QR',
        ]);

        return $changes ? ['category' => 'config', 'action' => 'payment_method.updated', 'summary' => "cambió {$kind} {$this->name}", 'detail' => AuditTrail::describe($changes), 'changes' => $changes] : null;
    }
}
