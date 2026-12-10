<?php

namespace App\Models;

use App\Http\Modules\Users\Models\User as ModuleUser;

/** Puente del esqueleto de Laravel. El modelo de verdad vive en el módulo Users. */
class User extends ModuleUser
{
}
