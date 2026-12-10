<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Payments\Repositories\VisitNoteRepository;
use App\Http\Modules\Payments\Resources\VisitNoteResource;
use App\Support\Result;
use Illuminate\Support\Str;

/**
 * Crea una nota rápida desde el "no pagó". Si ya existe una con el mismo texto (o el mismo id llegó antes), devuelve esa:
 * dos cobradores sin señal que escriben "No estaba" no duplican la nota.
 */
class CreateVisitNoteService extends BaseService
{
    public function __construct(private VisitNoteRepository $visitNoteRepository) {}

    public function execute(array $data): Result
    {
        try {
            $text = trim(preg_replace('/\s+/', ' ', $data['text']));
            $existing = (! empty($data['id']) ? $this->visitNoteRepository->getById($data['id']) : null) ?? $this->visitNoteRepository->findByText($text);
            if ($existing) {
                return Result::success(message: 'Esa nota ya estaba.', data: (new VisitNoteResource($existing))->resolve());
            }

            $note = $this->visitNoteRepository->create([
                'id' => $data['id'] ?? (string) Str::uuid7(),
                'text' => Str::ucfirst($text),
                'is_active' => true,
                'created_by' => auth()->id(),
            ]);

            return Result::success(message: 'Nota guardada.', data: (new VisitNoteResource($note))->resolve(), code: 201);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos guardar la nota.', message: $th->getMessage());
        }
    }
}
