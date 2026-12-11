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

    /** Cómo se cuentan en la bitácora ("4 pagos · 1 gasto"): [singular, plural]. */
    public const LABELS = [
        'payment.create' => ['pago', 'pagos'],
        'payment.no_pay' => ['no pagó', 'no pagó'],
        'client.create' => ['cliente nuevo', 'clientes nuevos'],
        'client.update' => ['cliente editado', 'clientes editados'],
        'client.locate' => ['casa marcada', 'casas marcadas'],
        'loan.create' => ['crédito', 'créditos'],
        'loan.renew' => ['renovación', 'renovaciones'],
        'expense.create' => ['gasto', 'gastos'],
        'visit_note.create' => ['nota rápida', 'notas rápidas'],
    ];

    public static function for(string $type): ?CommandHandler
    {
        $class = self::TYPES[$type] ?? null;

        return $class ? app($class) : null;
    }
}
