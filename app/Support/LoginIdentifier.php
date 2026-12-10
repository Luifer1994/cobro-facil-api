<?php

namespace App\Support;

/**
 * Se inicia sesión con celular o correo en el mismo campo.
 * Si al quitar espacios, guiones y el +57 quedan 10 dígitos, es un celular.
 */
class LoginIdentifier
{
    /** @return array{0: 'email'|'phone', 1: string} */
    public static function parse(string $login): array
    {
        $digits = preg_replace('/\D/', '', $login) ?? '';
        if (str_starts_with($digits, '57') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        if (! str_contains($login, '@') && strlen($digits) === 10) {
            return ['phone', $digits];
        }

        return ['email', mb_strtolower(trim($login))];
    }
}
