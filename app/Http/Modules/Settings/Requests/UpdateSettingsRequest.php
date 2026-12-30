<?php

namespace App\Http\Modules\Settings\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\Settings\Models\BusinessSetting;
use App\Support\Country;
use App\Support\LoanCharges;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'interest_options' => ['required', 'array', 'min:1', 'max:8'],
            'interest_options.*' => ['numeric', 'min:0', 'max:100', 'distinct'],
            'default_interest' => ['required', 'numeric', 'min:0', 'max:100'],
            'collectors_can_change_interest' => ['required', 'boolean'],
            'show_monthly_rate' => ['required', 'boolean'],
            'off_days' => ['present', 'array', 'max:6'],
            'off_days.*' => ['integer', 'between:0,6', 'distinct'],
            'skip_holidays' => ['required', 'boolean'],
            'frequencies' => ['required', 'array', 'min:1'],
            'frequencies.*' => [Rule::in(BusinessSetting::FREQUENCIES), 'distinct'],
            'rounding' => ['required', 'integer', Rule::in(Country::current()->money()['roundings'])],
            'overpayment_mode' => ['required', Rule::in(BusinessSetting::OVERPAYMENT_MODES)],
            'overdue_after' => ['required', 'integer', 'between:1,30'],
            'late_fee' => ['nullable', 'integer', 'min:0'],
            'geofence_alert' => ['required', 'boolean'],
            'geofence_meters' => ['required', 'integer', 'between:50,5000'],
            'live_tracking' => ['required', 'boolean'],
            'route_starts_at' => ['required', 'date_format:H:i'],
            'route_ends_at' => ['required', 'date_format:H:i', 'after:route_starts_at'],
            'void_requires_approval' => ['required', 'boolean'],
            'offline_mode' => ['required', 'boolean'],
            'whatsapp_reminders' => ['required', 'boolean'],
            ...LoanCharges::rules('loan_charges'),
        ];
    }

    public function attributes(): array
    {
        return [
            'interest_options' => 'opciones de interés',
            'interest_options.*' => 'opción de interés',
            'default_interest' => 'interés sugerido',
            'collectors_can_change_interest' => 'los cobradores pueden cambiar el interés',
            'show_monthly_rate' => 'mostrar la tasa mensual',
            'off_days' => 'días sin cobro',
            'skip_holidays' => 'saltar festivos',
            'frequencies' => 'frecuencias',
            'rounding' => 'redondeo',
            'overpayment_mode' => 'qué hacer si paga de más',
            'overdue_after' => 'cuotas para mora',
            'late_fee' => 'multa por mora',
            'geofence_alert' => 'alerta si cobra lejos de la casa',
            'geofence_meters' => 'distancia de alerta',
            'live_tracking' => 'ubicación en vivo',
            'route_starts_at' => 'inicio del horario de ruta',
            'route_ends_at' => 'fin del horario de ruta',
            'void_requires_approval' => 'anular pagos pide aprobación',
            'offline_mode' => 'modo sin internet',
            'whatsapp_reminders' => 'recordatorio por WhatsApp',
            'loan_charges' => 'cargos al prestar',
            'loan_charges.*.name' => 'nombre del cargo',
            'loan_charges.*.value' => 'valor del cargo',
        ];
    }
}
