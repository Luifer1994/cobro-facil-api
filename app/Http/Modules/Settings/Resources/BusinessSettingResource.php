<?php

namespace App\Http\Modules\Settings\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessSettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'interest_options' => array_map('floatval', $this->interest_options ?? []),
            'default_interest' => (float) $this->default_interest,
            'collectors_can_change_interest' => (bool) $this->collectors_can_change_interest,
            'show_monthly_rate' => (bool) $this->show_monthly_rate,
            'off_days' => array_map('intval', $this->off_days ?? []),
            'skip_holidays' => (bool) $this->skip_holidays,
            'frequencies' => array_values($this->frequencies ?? []),
            'rounding' => (int) $this->rounding,
            'overpayment_mode' => $this->overpayment_mode,
            'overdue_after' => (int) $this->overdue_after,
            'late_fee' => $this->late_fee,
            'geofence_alert' => (bool) $this->geofence_alert,
            'geofence_meters' => (int) $this->geofence_meters,
            'live_tracking' => (bool) $this->live_tracking,
            'route_starts_at' => substr((string) $this->route_starts_at, 0, 5),
            'route_ends_at' => substr((string) $this->route_ends_at, 0, 5),
            'void_requires_approval' => (bool) $this->void_requires_approval,
            'offline_mode' => (bool) $this->offline_mode,
            'whatsapp_reminders' => (bool) $this->whatsapp_reminders,
            'loan_charges' => array_map(fn (array $charge) => ['name' => $charge['name'], 'type' => $charge['type'], 'value' => (float) $charge['value']], $this->loan_charges ?? []),
        ];
    }
}
