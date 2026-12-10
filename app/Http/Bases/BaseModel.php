<?php

namespace App\Http\Bases;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Todo modelo de dominio extiende esta clase.
 * Un alcance global de producto (sede, sucursal) se engancha en booted() de la app nueva,
 * con un guard que no opere si la columna no existe.
 */
class BaseModel extends Model
{
    use HasUuids;
}
