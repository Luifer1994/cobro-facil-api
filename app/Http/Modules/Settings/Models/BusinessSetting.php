<?php

namespace App\Http\Modules\Settings\Models;

use App\Http\Bases\BaseModel;
use App\Support\AuditTrail;
use App\Support\Money;
use App\Traits\Auditable;
use App\Traits\Syncable;

class BusinessSetting extends BaseModel
{
    use Auditable, Syncable;

    /** Mismas claves que FREQ de src/lib/loan en la app. */
    public const FREQUENCIES = ['diario', 'semanal', 'quincenal', 'mensual', 'cada'];

    /** next: abona a la siguiente cuota · last: abona a las últimas y termina antes. */
    public const OVERPAYMENT_MODES = ['next', 'last'];

    protected $table = 'business_settings';

    protected $attributes = [
        'interest_options' => '[10,15,20,25]',
        'off_days' => '[0]',
        'frequencies' => '["diario","semanal","quincenal","mensual"]',
        'loan_charges' => '[]',
    ];

    protected $fillable = [
        'interest_options',
        'default_interest',
        'collectors_can_change_interest',
        'show_monthly_rate',
        'off_days',
        'skip_holidays',
        'frequencies',
        'rounding',
        'overpayment_mode',
        'overdue_after',
        'late_fee',
        'geofence_alert',
        'geofence_meters',
        'live_tracking',
        'route_starts_at',
        'route_ends_at',
        'void_requires_approval',
        'offline_mode',
        'whatsapp_reminders',
        'loan_charges',
    ];

    protected $casts = [
        'interest_options' => 'array',
        'default_interest' => 'float',
        'collectors_can_change_interest' => 'boolean',
        'show_monthly_rate' => 'boolean',
        'off_days' => 'array',
        'skip_holidays' => 'boolean',
        'frequencies' => 'array',
        'rounding' => 'integer',
        'overdue_after' => 'integer',
        'late_fee' => 'integer',
        'geofence_alert' => 'boolean',
        'geofence_meters' => 'integer',
        'live_tracking' => 'boolean',
        'void_requires_approval' => 'boolean',
        'offline_mode' => 'boolean',
        'whatsapp_reminders' => 'boolean',
        'loan_charges' => 'array',
    ];

    /** Nombres de la configuración en la bitácora (lo que se ve en la pantalla Configuración). */
    public const AUDIT_LABELS = [
        'interest_options' => 'Opciones de interés', 'default_interest' => 'Interés sugerido', 'collectors_can_change_interest' => 'Cobradores cambian el interés',
        'show_monthly_rate' => 'Tasa mensual equivalente', 'off_days' => 'Días sin cobro', 'skip_holidays' => 'Saltar festivos', 'frequencies' => 'Frecuencias',
        'rounding' => 'Redondeo', 'overpayment_mode' => 'Pago de más', 'overdue_after' => 'Cuotas para mora', 'late_fee' => 'Recargo por mora',
        'geofence_alert' => 'Alerta lejos de la casa', 'geofence_meters' => 'Metros para la alerta', 'live_tracking' => 'Ubicación en vivo',
        'route_starts_at' => 'Inicio de la ruta', 'route_ends_at' => 'Fin de la ruta', 'void_requires_approval' => 'Anular pide aprobación',
        'offline_mode' => 'Trabajo sin señal', 'whatsapp_reminders' => 'Recordatorios por WhatsApp', 'loan_charges' => 'Cargos del crédito',
    ];

    /** Bitácora: cada cambio de la configuración del negocio, con antes y después. */
    public function auditEvent(string $event): ?array
    {
        if ($event !== 'updated') {
            return null;
        }
        $days = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
        $changes = AuditTrail::diff($this, self::AUDIT_LABELS, [
            'default_interest' => fn ($value) => $value === null ? '—' : rtrim(rtrim(number_format((float) $value, 2, ',', ''), '0'), ',').' %',
            'interest_options' => fn ($value) => implode(', ', array_map(fn ($rate) => "{$rate} %", (array) $value)) ?: '—',
            'rounding' => fn ($value) => Money::format((int) $value),
            'late_fee' => fn ($value) => $value === null ? 'sin recargo' : Money::format((int) $value),
            'off_days' => fn ($value) => implode(', ', array_map(fn ($day) => $days[(int) $day] ?? $day, (array) $value)) ?: 'ninguno',
            'loan_charges' => fn ($value) => count((array) $value).' cargos',
        ]);

        return $changes ? ['category' => 'config', 'action' => 'settings.updated', 'summary' => count($changes) === 1 ? 'cambió '.mb_strtolower(reset($changes)['label']) : 'cambió la configuración', 'detail' => AuditTrail::describe($changes), 'changes' => $changes] : null;
    }
}
