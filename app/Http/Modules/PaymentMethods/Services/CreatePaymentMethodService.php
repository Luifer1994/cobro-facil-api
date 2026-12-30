<?php

namespace App\Http\Modules\PaymentMethods\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\PaymentMethods\Resources\PaymentMethodResource;
use App\Support\Result;
use App\Traits\CloudflareR2;
use Illuminate\Http\UploadedFile;

class CreatePaymentMethodService extends BaseService
{
    use CloudflareR2;

    public function __construct(private PaymentMethodRepository $paymentMethodRepository) {}

    public function execute(array $data): Result
    {
        $uploaded = [];

        try {
            $payload = [
                'name' => trim($data['name']),
                'is_system' => false,
                'owner_id' => $data['owner_id'] ?? null,
                'account_number' => $data['account_number'] ?? null,
                'account_holder' => $data['account_holder'] ?? null,
                'require_proof' => (bool) ($data['require_proof'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort' => $this->paymentMethodRepository->nextSort(),
            ];

            foreach (PaymentMethod::IMAGES as $field => $options) {
                $file = $data[$field] ?? null;
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $upload = $this->uploadOptimizedImageToR2($file, PaymentMethod::BUCKET_FOLDER, $options['max_width'], $options['quality']);
                if (! $upload['success']) {
                    array_map(fn ($url) => $this->deleteFile($url), $uploaded);

                    return Result::failure(error: 'No pudimos subir la imagen. Intenta de nuevo.');
                }

                $uploaded[] = $payload[$field.'_url'] = $upload['url'];
                $payload[$field.'_uploaded_at'] = now();
            }

            $method = $this->paymentMethodRepository->create($payload);
            // Una cuenta personal es solo de su dueño; un medio del negocio puede limitarse a ciertas personas.
            $this->paymentMethodRepository->syncUsers($method, $payload['owner_id'] || empty($data['restrict_users']) ? [] : ($data['user_ids'] ?? []));
            $method = $this->paymentMethodRepository->getById($method->id);

            return Result::success(message: self::MESSAGE_CREATED_SUCCESS, data: (new PaymentMethodResource($method))->resolve());
        } catch (\Throwable $th) {
            array_map(fn ($url) => $this->deleteFile($url), $uploaded);

            return Result::failure(error: self::MESSAGE_CREATED_FAILURE, message: $th->getMessage());
        }
    }
}
