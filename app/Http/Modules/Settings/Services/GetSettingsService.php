<?php

namespace App\Http\Modules\Settings\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Http\Modules\Settings\Resources\BusinessSettingResource;
use App\Support\Result;

class GetSettingsService extends BaseService
{
    public function __construct(private BusinessSettingRepository $businessSettingRepository) {}

    public function execute(): Result
    {
        try {
            $setting = $this->businessSettingRepository->current();

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: (new BusinessSettingResource($setting))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
