<?php

namespace App\Support;

/**
 * Se inicia sesión con celular o correo en el mismo campo. El celular se guarda sin indicativo ("3001234567"), pero se puede
 * escribir con él ("+57 300 123 4567", "+593 99 123 4567") o con el 0 de adelante que se usa en algunos países.
 */
class LoginIdentifier
{
    /** @return array{0: 'email'|'phone', 1: string[]} Los valores con que puede estar guardado. */
    public static function parse(string $login): array
    {
        $digits = preg_replace('/\D/', '', $login) ?? '';
        $phones = str_contains($login, '@') ? [] : self::phones($digits);

        return $phones ? ['phone', $phones] : ['email', [mb_strtolower(trim($login))]];
    }

    /** @return string[] */
    private static function phones(string $digits): array
    {
        $national = ltrim($digits, '0');
        $phones = [];
        foreach (Country::codes() as $code) {
            $country = Country::of($code);
            $lengths = $country->phoneDigits();
            if (in_array(strlen($national), $lengths, true)) {
                $phones[] = $national;
            }
            // Con indicativo; el 9 de los celulares de Argentina va entre el indicativo y el número.
            foreach ([$country->dial().$country->mobilePrefix(), $country->dial()] as $prefix) {
                $rest = ltrim(substr($digits, strlen($prefix)), '0');
                if (str_starts_with($digits, $prefix) && in_array(strlen($rest), $lengths, true)) {
                    $phones[] = $rest;
                }
            }
        }

        return array_values(array_unique($phones));
    }
}
