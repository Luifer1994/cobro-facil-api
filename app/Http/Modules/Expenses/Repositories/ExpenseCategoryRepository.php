<?php

namespace App\Http\Modules\Expenses\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Expenses\Models\ExpenseCategory;
use App\Support\Country;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class ExpenseCategoryRepository extends BaseRepository
{
    public function __construct(protected ExpenseCategory $category)
    {
        parent::__construct($category);
    }

    public function getById(string $id): ?ExpenseCategory
    {
        return $this->category->newQuery()->where('id', $id)->first();
    }

    /** Todas, en el orden del negocio. */
    public function getAll(bool $onlyActive = false): Collection
    {
        return $this->category->newQuery()
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->orderBy('sort')
            ->orderBy('name')
            ->get();
    }

    public function nextSort(): int
    {
        return (int) $this->category->newQuery()->max('sort') + 1;
    }

    public function nameTaken(string $name, ?string $exceptId = null): bool
    {
        return $this->category->newQuery()
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim($name))])
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->exists();
    }

    /** Las de siempre, si el negocio todavía no tiene ninguna (al crear el negocio y en tenants:refresh). */
    public function ensureDefaults(): void
    {
        if ($this->category->newQuery()->exists()) {
            return;
        }
        // Los topes sugeridos están en pesos colombianos: en otra moneda nacen sin tope.
        $inPesos = Country::current()->currency === 'COP';
        foreach (ExpenseCategory::DEFAULTS as $sort => $attributes) {
            $this->category->newQuery()->create([...$attributes, 'daily_cap' => $inPesos ? $attributes['daily_cap'] : null, 'id' => (string) Str::uuid7(), 'sort' => $sort, 'is_active' => true]);
        }
    }
}
