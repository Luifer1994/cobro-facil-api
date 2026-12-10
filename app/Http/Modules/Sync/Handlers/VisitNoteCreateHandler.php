<?php

namespace App\Http\Modules\Sync\Handlers;

use App\Http\Modules\Payments\Requests\CreateVisitNoteRequest;
use App\Http\Modules\Payments\Services\CreateVisitNoteService;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Support\Result;

/** visit_note.create → nota rápida nueva del "no pagó". Si ya había una igual, el celular recibe esa. */
class VisitNoteCreateHandler extends CommandHandler
{
    public function __construct(private CreateVisitNoteService $service) {}

    public function permission(): string
    {
        return 'payments-create';
    }

    public function request(): string
    {
        return CreateVisitNoteRequest::class;
    }

    public function run(array $data, array $command): Result
    {
        return $this->service->execute($data);
    }

    public function changes(array $command, SyncChangeRepository $changes): array
    {
        return ['visit_notes' => $changes->visitNotesByIds([$command['entity_id']])];
    }
}
