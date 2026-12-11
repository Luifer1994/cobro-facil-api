<?php

namespace App\Http\Modules\Payments\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Payments\Models\VisitNote;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class VisitNoteRepository extends BaseRepository
{
    public function __construct(protected VisitNote $note)
    {
        parent::__construct($note);
    }

    public function getById(string $id): ?VisitNote
    {
        return $this->note->newQuery()->where('id', $id)->first();
    }

    public function findByText(string $text): ?VisitNote
    {
        return $this->note->newQuery()->whereRaw('lower(text) = ?', [mb_strtolower(trim($text))])->first();
    }

    /** Las de siempre, si el negocio todavía no tiene ninguna (al crear el negocio y en tenants:refresh). */
    public function ensureDefaults(): void
    {
        if ($this->note->newQuery()->exists()) {
            return;
        }
        foreach (VisitNote::DEFAULTS as $text) {
            $this->note->newQuery()->create(['id' => (string) Str::uuid7(), 'text' => $text, 'is_active' => true]);
        }
    }

    /** Activas, las más usadas primero. */
    public function getActive(): Collection
    {
        return $this->note->newQuery()->where('is_active', true)->orderByDesc('uses')->orderBy('created_at')->get();
    }

    public function countUse(string $id): void
    {
        $note = $this->getById($id);
        $note?->update(['uses' => $note->uses + 1]);
    }
}
