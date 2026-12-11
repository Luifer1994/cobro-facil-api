<?php

namespace App\Http\Modules\Sync\Support;

use App\Http\Modules\Sync\Handlers\ClientCreateHandler;
use App\Http\Modules\Sync\Handlers\ClientLocateHandler;
use App\Http\Modules\Sync\Handlers\ClientUpdateHandler;
use App\Http\Modules\Sync\Handlers\CommandHandler;
use App\Http\Modules\Sync\Handlers\ExpenseCreateHandler;
use App\Http\Modules\Sync\Handlers\LoanCreateHandler;
use App\Http\Modules\Sync\Handlers\LoanRenewHandler;
use App\Http\Modules\Sync\Handlers\PaymentCreateHandler;
use App\Http\Modules\Sync\Handlers\PaymentNoPayHandler;
use App\Http\Modules\Sync\Handlers\VisitNoteCreateHandler;

/** Los tipos de comando que entiende el servidor: los mismos que declara cada módulo de la app en su manifiesto sin señal (src/modules/<m>/offline). */
class CommandHandlers
{
    public const TYPES = [
        'payment.create' => PaymentCreateHandler::class,
        'payment.no_pay' => PaymentNoPayHandler::class,
        'client.create' => ClientCreateHandler::class,
        'client.update' => ClientUpdateHandler::class,
        'client.locate' => ClientLocateHandler::class,
        'loan.create' => LoanCreateHandler::class,
        'loan.renew' => LoanRenewHandler::class,
        'expense.create' => ExpenseCreateHandler::class,
        'visit_note.create' => VisitNoteCreateHandler::class,
    ];

    public static function for(string $type): ?CommandHandler
    {
        $class = self::TYPES[$type] ?? null;

        return $class ? app($class) : null;
    }
}
