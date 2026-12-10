<?php

namespace App\Http\Modules\Settings\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Http\Modules\Settings\Resources\BusinessSettingResource;
use App\Support\Result;

/** Los créditos ya creados no cambian: guardan sus condiciones al crearse. */
class UpdateSettingsService extends BaseService
{
    public function __construct(private BusinessSettingRepository $businessSettingRepository) {}

    public function execute(array $data): Result
    {
        try {
            if (! in_array((float) $data['default_interest'], array_map('floatval', $data['interest_options']), true)) {
                $data['interest_options'][] = $data['default_interest'];
            }
            $options = array_map('floatval', $data['interest_options']);
            sort($options);
            $data['interest_options'] = array_values(array_unique($options));
            $data['off_days'] = array_values(array_unique(array_map('intval', $data['off_days'])));
            $data['loan_charges'] = array_map(fn (array $charge) => ['name' => trim($charge['name']), 'type' => $charge['type'], 'value' => (float) $charge['value']], $data['loan_charges'] ?? []);

            $current = $this->businessSettingRepository->current();
            $setting = $this->businessSettingRepository->update($current->getKey(), $data);

            return Result::success(message: self::MESSAGE_UPDATED_SUCCESS, data: (new BusinessSettingResource($setting))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_UPDATED_FAILURE, message: $th->getMessage());
        }
    }
}
