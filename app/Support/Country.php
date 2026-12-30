<?php

namespace App\Support;

/**
 * El país de un negocio: moneda, indicativo, celular, documentos, festivos y hora. La tabla está en resources/countries.json
 * y es la misma de la app (src/lib/country/countries.json) y de la página (src/lib/countries.json): si cambia una, cambian todas.
 *
 * La plata se guarda siempre en enteros de la unidad más pequeña que usa el país: pesos en Colombia (1), centavos en
 * Ecuador o Perú (100 = un dólar o un sol). Por eso las cuentas son las mismas en todos y solo cambia cómo se muestra.
 */
final class Country
{
    public const DEFAULT = 'CO';

    private static ?array $table = null;

    private function __construct(public readonly string $code, public readonly string $currency) {}

    /** @return array{currencies: array<string, array>, countries: array<string, array>} */
    private static function table(): array
    {
        return self::$table ??= json_decode((string) file_get_contents(dirname(__DIR__, 2).'/resources/countries.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return string[] */
    public static function codes(): array
    {
        return array_keys(self::table()['countries']);
    }

    /** Un país que no está en la tabla cae en Colombia; una moneda que no es de ese país, en la primera suya. */
    public static function of(?string $code, ?string $currency = null): self
    {
        $code = isset(self::table()['countries'][$code ?? '']) ? $code : self::DEFAULT;
        $currencies = self::table()['countries'][$code]['currencies'];

        return new self($code, in_array($currency, $currencies, true) ? $currency : $currencies[0]);
    }

    /** El del negocio abierto; en la plataforma, Colombia. */
    public static function current(): self
    {
        $tenant = tenancy()->initialized ? tenancy()->tenant : null;

        return self::of($tenant?->country, $tenant?->currency);
    }

    public function name(): string
    {
        return $this->data()['name'];
    }

    public function dial(): string
    {
        return $this->data()['dial'];
    }

    /** Lo que va entre el indicativo y el celular en WhatsApp (el 9 de Argentina). */
    public function mobilePrefix(): string
    {
        return $this->data()['mobile'];
    }

    /** @return string[] */
    public function currencies(): array
    {
        return $this->data()['currencies'];
    }

    /** @return string[] */
    public function timezones(): array
    {
        return array_column($this->data()['timezones'], 'id');
    }

    /** @return array{symbol:string, decimals:int, locale:string, roundings:int[], rounding:int, min_amount:int, min_loan:int} */
    public function money(): array
    {
        return self::table()['currencies'][$this->currency];
    }

    /** Cuántos dígitos lleva un celular, sin indicativo. @return int[] */
    public function phoneDigits(): array
    {
        return $this->data()['phone'];
    }

    /** Regla del celular: solo los dígitos nacionales ("3004567890"), sin indicativo. */
    public function phoneRule(): string
    {
        $digits = $this->phoneDigits();

        return count($digits) === 1 ? "digits:{$digits[0]}" : 'digits_between:'.min($digits).','.max($digits);
    }

    /** Con qué se identifica una persona: { name, short, gender, pattern, rule }. */
    public function document(): array
    {
        return $this->data()['document'];
    }

    /** "la cédula", "esa cédula", "el DNI", "ese DNI" (`$article`: el, ese, un o del). */
    public function documentName(string $article = ''): string
    {
        $document = $this->document();
        $feminine = ['el' => 'la', 'ese' => 'esa', 'un' => 'una', 'del' => 'de la'];
        $word = $document['gender'] === 'f' ? ($feminine[$article] ?? $article) : $article;

        return trim("{$word} {$document['name']}");
    }

    public function documentMessage(): string
    {
        return ucfirst($this->documentName('el')).' lleva '.$this->document()['rule'].'.';
    }

    public function documentRule(): string
    {
        return 'regex:/'.$this->document()['pattern'].'/';
    }

    /** Como se guarda: sin puntos ni espacios y en mayúsculas (los guiones solo quedan donde son parte del número). */
    public function cleanDocument(string $value): string
    {
        if ($this->code === self::DEFAULT) {
            return preg_replace('/\D/', '', $value) ?? '';
        }

        return preg_replace(empty($this->document()['dash']) ? '/[^A-Z0-9]/' : '/[^A-Z0-9-]/', '', mb_strtoupper($value)) ?? '';
    }

    /** Documentos con que se registra un negocio. @return array<string, array{label:string, pattern:string, rule:string}> */
    public function businessDocuments(): array
    {
        return array_column($this->data()['business'], null, 'type');
    }

    private function data(): array
    {
        return self::table()['countries'][$this->code];
    }
}
