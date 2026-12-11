<?php

namespace App\Http\Modules\Sync\Requests;

use App\Http\Bases\BaseFormRequest;
use Illuminate\Http\UploadedFile;

/**
 * Lote de comandos del celular: JSON `{ commands: [...] }`, o multipart con `commands` (JSON en texto) y las fotos en
 * `files[<comando>][<campo>]`. El payload de cada comando lo valida su handler con las reglas de su endpoint.
 */
class PushSyncRequest extends BaseFormRequest
{
    public const MAX_COMMANDS = 25;

    protected function prepareForValidation(): void
    {
        $commands = $this->input('commands');
        if (is_string($commands)) {
            $this->merge(['commands' => json_decode($commands, true) ?? []]);
        }
    }

    public function rules(): array
    {
        return [
            'commands' => ['required', 'array', 'min:1', 'max:'.self::MAX_COMMANDS],
            'commands.*.id' => ['required', 'uuid', 'distinct'],
            'commands.*.type' => ['required', 'string', 'max:40'],
            'commands.*.entity_id' => ['nullable', 'uuid'],
            'commands.*.payload' => ['present', 'array'],
            'commands.*.recorded_at' => ['nullable', 'date'],
            // El celular no tenía señal cuando lo hizo (la bitácora lo marca "sin señal").
            'commands.*.offline' => ['nullable', 'boolean'],
            'commands.*.depends_on' => ['nullable', 'array'],
            'commands.*.depends_on.*' => ['uuid'],
        ];
    }

    /** @return array<string, array<string, UploadedFile>> */
    public function commandFiles(): array
    {
        $files = $this->file('files');

        return is_array($files) ? $files : [];
    }
}
