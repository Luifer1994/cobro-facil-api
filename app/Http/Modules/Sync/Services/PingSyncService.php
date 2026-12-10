<?php

namespace App\Http\Modules\Sync\Services;

use App\Http\Bases\BaseService;
use App\Support\Result;

/** Sondeo liviano: si responde, hay conexión real con el servidor (sin tocar la base). */
class PingSyncService extends BaseService
{
    public function execute(): Result
    {
        return Result::success(message: 'pong', data: ['server_time' => now()->toIso8601String()]);
    }
}
