<?php

namespace App\Http\Bases;

use App\Exceptions\BusinessRuleException;
use App\Traits\CloudflareR2;
use Illuminate\Support\Str;

class BaseService
{
    use CloudflareR2;

    const MESSAGE_CREATED_SUCCESS = 'Registro creado correctamente';

    const MESSAGE_UPDATED_SUCCESS = 'Registro actualizado correctamente';

    const MESSAGE_DELETED_SUCCESS = 'Registro eliminado correctamente';

    const MESSAGE_GETS_SUCCESS = 'Registros obtenidos correctamente';

    const MESSAGE_GET_SUCCESS = 'Registro obtenido correctamente';

    const MESSAGE_CREATED_FAILURE = 'Error al crear el registro';

    const MESSAGE_UPDATED_FAILURE = 'Error al actualizar el registro';

    const MESSAGE_DELETED_FAILURE = 'Error al eliminar el registro';

    const MESSAGE_GETS_FAILURE = 'Error al obtener los registros';

    const MESSAGE_GET_FAILURE = 'Error al obtener el registro';

    const MESSAGE_NOT_FOUND = 'Registro no encontrado';

    const MESSAGE_NOT_FOUND_FAILURE = 'No se encontró el registro';

    public function throwBusinessRuleException(string $message): void
    {
        throw new BusinessRuleException($message);
    }

    public function generateUUID(): string
    {
        return Str::uuid()->toString();
    }
}
