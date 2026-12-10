<?php

namespace App\Http\Modules\Expenses\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Expenses\Repositories\ExpenseCategoryRepository;
use App\Http\Modules\Expenses\Resources\ExpenseCategoryResource;
use App\Support\Result;

/** Crea (sin id) o edita una categoría de gasto. El nombre no se repite. */
class SaveExpenseCategoryService extends BaseService
{
    public function __construct(private ExpenseCategoryRepository $categoryRepository) {}

    public function execute(?string $id, array $data): Result
    {
        try {
            if ($id && ! $this->categoryRepository->getById($id)) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, code: 404);
            }
            if ($this->categoryRepository->nameTaken($data['name'], $id)) {
                return Result::failure(error: 'Ya hay una categoría con ese nombre.', code: 422);
            }

            $attributes = [
                'name' => trim($data['name']),
                'icon' => $data['icon'],
                'daily_cap' => $data['daily_cap'] ?? null,
                'requires_photo' => (bool) $data['requires_photo'],
                'is_active' => (bool) ($data['is_active'] ?? true),
            ];
            $category = $id
                ? $this->categoryRepository->update($id, $attributes)
                : $this->categoryRepository->create([...$attributes, 'sort' => $this->categoryRepository->nextSort()]);

            return Result::success(
                message: $id ? self::MESSAGE_UPDATED_SUCCESS : self::MESSAGE_CREATED_SUCCESS,
                data: (new ExpenseCategoryResource($category))->resolve(),
                code: $id ? 200 : 201,
            );
        } catch (\Throwable $th) {
            return Result::failure(error: $id ? self::MESSAGE_UPDATED_FAILURE : self::MESSAGE_CREATED_FAILURE, message: $th->getMessage());
        }
    }
}
