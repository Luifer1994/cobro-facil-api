<?php

namespace App\Support;

/**
 * Documento de un negocio según su país (NIT o cédula en Colombia, RUC en Perú o Ecuador, RFC en México…) y el formato con
 * que se guarda: sin puntos ni espacios, en mayúsculas. Los tipos y sus reglas están en resources/countries.json.
 */
class DocumentNumber
{
    /** @return string[] */
    public static function types(Country $country): array
    {
        return array_keys($country->businessDocuments());
    }

    /** Regla de validación que depende del país y del tipo elegidos en el mismo request. */
    public static function rule(Country $country, ?string $type): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($country, $type) {
            $document = $country->businessDocuments()[$type] ?? null;
            if ($document && ! preg_match('/'.$document['pattern'].'/u', (string) $value)) {
                $fail("{$document['label']}: lleva {$document['rule']}.");
            }
        };
    }
}
