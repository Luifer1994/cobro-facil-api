<?php

namespace App\Http\Modules\PaymentMethods\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\PaymentMethods\Resources\PaymentMethodResource;
use App\Support\Result;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UpdatePaymentMethodService extends BaseService
{
    public function __construct(private PaymentMethodRepository $paymentMethodRepository) {}

    public function execute(string $id, array $data): Result
    {
        $stored = [];

        try {
            $current = $this->paymentMethodRepository->getById($id);
            if (! $current) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }
            if ($current->is_system) {
                return Result::failure(error: 'Este medio lo crea el sistema y no se puede cambiar', code: 403);
            }

            $payload = [];
            foreach (['account_number', 'account_holder', 'require_proof', 'is_active'] as $field) {
                if (array_key_exists($field, $data)) {
                    $payload[$field] = $data[$field];
                }
            }
            if (! empty($data['name'])) {
                $payload['name'] = trim($data['name']);
            }

            foreach (PaymentMethod::IMAGES as $field => $column) {
                $file = $data[$field] ?? null;
                if ($file instanceof UploadedFile) {
                    $stored[] = $payload[$column] = $file->store('payment-methods', 'local');
                    $payload[$field.'_uploaded_at'] = now();
                } elseif (! empty($data['remove_'.$field])) {
                    $payload[$column] = null;
                    $payload[$field.'_uploaded_at'] = null;
                }
            }

            $method = $this->paymentMethodRepository->update($id, $payload);

            $replaced = collect(PaymentMethod::IMAGES)
                ->filter(fn ($column) => $current->{$column} && $current->{$column} !== $method->{$column})
                ->map(fn ($column) => $current->{$column})
                ->values()
                ->all();
            Storage::disk('local')->delete($replaced);

            return Result::success(message: self::MESSAGE_UPDATED_SUCCESS, data: (new PaymentMethodResource($method))->resolve());
        } catch (\Throwable $th) {
            Storage::disk('local')->delete($stored);

            return Result::failure(error: self::MESSAGE_UPDATED_FAILURE, message: $th->getMessage());
        }
    }
}
