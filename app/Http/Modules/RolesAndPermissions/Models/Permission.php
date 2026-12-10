<?php

namespace App\Http\Modules\RolesAndPermissions\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    protected $guard_name = 'api';
}
