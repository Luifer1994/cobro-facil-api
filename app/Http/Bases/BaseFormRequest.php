<?php

namespace App\Http\Bases;

use App\Facades\Response;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpFoundation\JsonResponse;

class BaseFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            Response::apiJson(
                message: 'Error de validación',
                data: $validator->errors(),
                statusCode: JsonResponse::HTTP_UNPROCESSABLE_ENTITY
            )
        );
    }
}
