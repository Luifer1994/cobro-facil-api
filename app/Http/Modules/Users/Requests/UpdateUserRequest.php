<?php

namespace App\Http\Modules\Users\Requests;

/** Mismas reglas que crear; la contraseña es opcional (vacía = no cambia). */
class UpdateUserRequest extends CreateUserRequest {}
