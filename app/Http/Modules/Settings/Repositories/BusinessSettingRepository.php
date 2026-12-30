<?php

namespace App\Http\Modules\Settings\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Settings\Models\BusinessSetting;
use App\Support\Country;

class BusinessSettingRepository extends BaseRepository
{
    public function __construct(protected BusinessSetting $businessSetting)
    {
        parent::__construct($businessSetting);
    }

    /** La única fila del negocio; si no existe, nace con los valores por defecto y el redondeo de su moneda. */
    public function current(): BusinessSetting
    {
        $setting = $this->businessSetting->newQuery()->first();
        if ($setting) {
            return $setting;
        }

        return $this->businessSetting->newQuery()->create(['rounding' => Country::current()->money()['rounding']])->refresh();
    }
}
