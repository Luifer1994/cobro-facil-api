<?php

namespace App\Support;

/**
 * Documentos de un negocio en Colombia y el formato con que se guardan:
 * NIT con dígito de verificación (900123456-7), cédula solo dígitos, CE en mayúsculas.
 */
class DocumentNumber
{
    public const TYPES = ['NIT', 'CC', 'CE'];

    private const PATTERNS = [
        'NIT' => '/^\d{6,10}-\d$/',
        'CC' => '/^\d{5,10}$/',
        'CE' => '/^[A-Z0-9]{3,15}$/',
    ];

    private const MESSAGES = [
        'NIT' => 'El NIT va con su dígito de verificación, así: 900123456-7.',
        'CC' => 'La cédula lleva solo números (entre 5 y 10).',
        'CE' => 'La cédula de extranjería lleva letras y números (de 3 a 15).',
    ];

    /** Regla de validación que depende del tipo elegido en el mismo request. */
    public static function rule(?string $type): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($type) {
            $pattern = self::PATTERNS[$type] ?? null;
            if ($pattern && ! preg_match($pattern, (string) $value)) {
                $fail(self::MESSAGES[$type]);
            }
        };
    }
}
