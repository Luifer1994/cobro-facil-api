<?php

namespace App\Http\Modules\PaymentMethods\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\PaymentMethods\Resources\PaymentMethodResource;
use App\Support\Result;
use App\Traits\CloudflareR2;
use Illuminate\Http\UploadedFile;

class UpdatePaymentMethodService extends BaseService
{
    use CloudflareR2;

    public function __construct(private PaymentMethodRepository $paymentMethodRepository) {}

    public function execute(string $id, array $data): Result
    {
        $uploaded = [];

        try {
            $current = $this->paymentMethodRepository->getById($id);
            if (! $current) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }
            if ($current->is_system) {
                return Result::failure(error: 'Este medio lo crea el sistema y no se puede cambiar', code: 403);
            }

            $payload = [];
            foreach (['account_number', 'account_holder', 'require_proof', 'is_active', 'owner_id'] as $field) {
                if (array_key_exists($field, $data)) {
                    $payload[$field] = $data[$field];
                }
            }
            if (! empty($data['name'])) {
                $payload['name'] = trim($data['name']);
            }

            foreach (PaymentMethod::IMAGES as $field => $options) {
                $file = $data[$field] ?? null;
                if ($file instanceof UploadedFile) {
                    $upload = $this->uploadOptimizedImageToR2($file, PaymentMethod::BUCKET_FOLDER, $options['max_width'], $options['quality']);
                    if (! $upload['success']) {
                        array_map(fn ($url) => $this->deleteFile($url), $uploaded);

                        return Result::failure(error: 'No pudimos subir la imagen. Intenta de nuevo.');
                    }
                    $uploaded[] = $payload[$field.'_url'] = $upload['url'];
                    $payload[$field.'_uploaded_at'] = now();
                } elseif (! empty($data['remove_'.$field])) {
                    $payload[$field.'_url'] = null;
                    $payload[$field.'_uploaded_at'] = null;
                }
            }

            $method = $this->paymentMethodRepository->update($id, $payload);
            if (array_key_exists('restrict_users', $data) || array_key_exists('owner_id', $data)) {
                $restricted = array_key_exists('restrict_users', $data) ? (bool) $data['restrict_users'] : $method->users()->exists();
                $this->paymentMethodRepository->syncUsers($method, $method->owner_id || ! $restricted ? [] : ($data['user_ids'] ?? $method->users()->pluck('users.id')->all()));
                $method->touchSync();
            }
            $method = $this->paymentMethodRepository->getById($id);

            foreach (array_keys(PaymentMethod::IMAGES) as $field) {
                $before = $current->{$field.'_url'};
                if ($before && $before !== $method->{$field.'_url'}) {
                    $this->deleteFile($before);
                }
            }

            return Result::success(message: self::MESSAGE_UPDATED_SUCCESS, data: (new PaymentMethodResource($method))->resolve());
        } catch (\Throwable $th) {
            array_map(fn ($url) => $this->deleteFile($url), $uploaded);

            return Result::failure(error: self::MESSAGE_UPDATED_FAILURE, message: $th->getMessage());
        }
    }
}
