<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Payments\Repositories\VisitNoteRepository;
use App\Http\Modules\Payments\Resources\VisitNoteResource;
use App\Support\Result;

class GetVisitNotesService extends BaseService
{
    public function __construct(private VisitNoteRepository $visitNoteRepository) {}

    public function execute(): Result
    {
        try {
            return Result::success(
                message: self::MESSAGE_GETS_SUCCESS,
                data: $this->visitNoteRepository->getActive()->map(fn ($note) => (new VisitNoteResource($note))->resolve())->values(),
            );
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
