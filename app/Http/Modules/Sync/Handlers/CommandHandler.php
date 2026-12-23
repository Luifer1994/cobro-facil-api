<?php

namespace App\Http\Modules\Sync\Handlers;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Support\Result;
use Illuminate\Support\Collection;

/**
 * Aplica un tipo de comando del celular llamando al service de siempre: las reglas de negocio quedan en un solo lugar.
 * Valida con las mismas reglas del FormRequest del endpoint y dice qué registros devolver al celular (`changes`).
 */
abstract class CommandHandler
{
    /** Permiso que necesita (`a|b` = cualquiera de los dos). */
    abstract public function permission(): string;

    /** @return class-string<BaseFormRequest> */
    abstract public function request(): string;

    /** Campos que pueden llegar como archivo (`files[<comando>][<campo>]`). */
    public function files(): array
    {
        return [];
    }

    /** El `{id}` de la ruta del endpoint, si sus reglas lo usan (editar). */
    public function routeId(array $command): ?string
    {
        return null;
    }

    /**
     * Ajusta el comando antes de aplicarlo: p. ej. un crédito prestado sin señal a un cliente que ya existía apunta al de
     * verdad (ver ClientAliases).
     */
    public function prepare(array $command): array
    {
        return $command;
    }

    /** Si ya está resuelto sin aplicar nada (p. ej. el cliente ya existía), la respuesta; null para seguir normal. */
    public function settled(array $command): ?Result
    {
        return null;
    }

    /** $data ya validado, con `id` = entity_id y `recorded_at` del celular. */
    abstract public function run(array $data, array $command): Result;

    /** @return array<string, Collection> registros canónicos por tabla del pull */
    abstract public function changes(array $command, SyncChangeRepository $changes): array;
}
