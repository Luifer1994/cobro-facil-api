<?php

namespace App\Http\Modules\Expenses\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Expenses\Repositories\ExpenseCategoryRepository;
use App\Http\Modules\Expenses\Resources\ExpenseCategoryResource;
use App\Support\Result;

class GetAllExpenseCategoryService extends BaseService
{
    public function __construct(private ExpenseCategoryRepository $categoryRepository) {}

    public function execute(): Result
    {
        try {
            return Result::success(
                message: self::MESSAGE_GETS_SUCCESS,
                data: $this->categoryRepository->getAll()->map(fn ($category) => (new ExpenseCategoryResource($category))->resolve())->values(),
            );
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
