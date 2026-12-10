<?php

namespace App\Http\Bases;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class BaseRepository
{
    public function __construct(protected Model $model) {}

    public function find(int|string $id): ?Model
    {
        return $this->model->find($id);
    }

    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    public function update(int|string $id, array $data): Model
    {
        $model = $this->model->find($id);

        if (! $model) {
            throw new \RuntimeException('Registro no encontrado.');
        }

        $model->update($data);

        return $model->refresh();
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }

    public function findOrFail(int|string $id): Model
    {
        return $this->model->newQuery()->findOrFail($id);
    }

    public function updateOrCreate(array $attributes, array $values = []): Model
    {
        return $this->model->updateOrCreate($attributes, $values);
    }

    public function firstOrCreate(array $attributes, array $values = []): Model
    {
        return $this->model->newQuery()->firstOrCreate($attributes, $values);
    }

    public function get(array $where = []): Collection
    {
        $query = $this->model->newQuery();
        if ($where !== []) {
            $query->where($where);
        }

        return $query->get();
    }
}
