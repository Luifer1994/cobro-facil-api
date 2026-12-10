<?php

namespace App\Http\Modules\Settings\Models;

use App\Http\Bases\BaseModel;
use App\Traits\Syncable;

class BusinessSetting extends BaseModel
{
    use Syncable;

    /** Mismas claves que FREQ de src/lib/loan en la app. */
    public const FREQUENCIES = ['diario', 'semanal', 'quincenal', 'mensual', 'cada'];

    public const ROUNDINGS = [100, 500, 1000];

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
}
