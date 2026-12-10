<?php

namespace App\Http\Modules\Sync\Support;

use App\Http\Modules\Sync\Handlers\CommandHandler;
use Illuminate\Support\Facades\Validator;

/**
 * Valida un comando con las reglas, nombres y mensajes del FormRequest de su endpoint. Arma el request con el usuario
 * de la sesión y, si las reglas lo piden, el `{id}` de la ruta (p. ej. la cédula única que ignora al mismo cliente).
 */
class CommandValidator
{
    /** @return array{0: array, 1: ?string} datos validados, o null y el primer error */
    public static function validate(CommandHandler $handler, array $command, array $input): array
    {
        $class = $handler->request();
        $request = $class::create('/', 'POST', $input);
        $request->setUserResolver(fn () => auth()->user());
        $routeId = $handler->routeId($command);
        $request->setRouteResolver(fn () => new class($routeId)
        {
            public function __construct(private ?string $id) {}

            public function parameter(string $name, mixed $default = null): mixed
            {
                return $name === 'id' ? $this->id : $default;
            }
        });

        $validator = Validator::make($input, $request->rules(), $request->messages(), $request->attributes());
        if ($validator->fails()) {
            return [[], $validator->errors()->first()];
        }

        return [$validator->validated(), null];
    }
}
