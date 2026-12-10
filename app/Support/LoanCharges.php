<?php

namespace App\Support;

/**
 * Cargos que se descuentan de lo que se entrega (seguro, papelería…). El cliente debe el monto completo.
 * percent: porcentaje del monto, redondeado al peso · fixed: valor fijo. Mismo cálculo que `loanCharges` en src/lib/loan.
 */
class LoanCharges
{
    public const PERCENT = 'percent';

    public const FIXED = 'fixed';

    public const TYPES = [self::PERCENT, self::FIXED];

    /** Reglas de una lista de cargos (configuración del negocio y crédito). Un porcentaje no pasa de 50 %. */
    public static function rules(string $field): array
    {
        return [
            $field => ['present', 'array', 'max:5'],
            "{$field}.*.name" => ['required', 'string', 'max:40', 'distinct'],
            "{$field}.*.type" => ['required', 'in:'.implode(',', self::TYPES)],
            "{$field}.*.value" => ['required', 'numeric', 'gt:0', 'max:10000000'],
            "{$field}.*" => [function (string $attribute, mixed $charge, \Closure $fail) {
                if (is_array($charge) && ($charge['type'] ?? null) === self::PERCENT && (float) ($charge['value'] ?? 0) > 50) {
                    $fail('Un cargo en porcentaje no puede pasar de 50 %.');
                }
            }],
        ];
    }

    /**
     * @param  array<int, array{name:string, type:string, value:float|int|string}>  $charges
     * @return array<int, array{name:string, type:string, value:float, amount:int}>
     */
    public static function compute(array $charges, int $amount): array
    {
        return array_values(array_filter(array_map(function (array $charge) use ($amount) {
            $value = max(0, (float) $charge['value']);
            $computed = $charge['type'] === self::PERCENT ? (int) round($amount * $value / 100) : (int) round($value);

            return ['name' => trim((string) $charge['name']), 'type' => $charge['type'], 'value' => $value, 'amount' => $computed];
        }, $charges), fn (array $charge) => $charge['amount'] > 0 && $charge['name'] !== ''));
    }
}
