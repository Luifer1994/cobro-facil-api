<?php

namespace App\Http\Modules\PaymentMethods\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\PaymentMethods\Resources\PaymentMethodResource;
use App\Support\Result;
use App\Traits\CloudflareR2;
use Illuminate\Http\UploadedFile;

/** Crea (sin `id`) o cambia una cuenta personal de quien la registra, con su logo y su QR. Solo puede tocar las suyas. */
class SaveOwnPaymentMethodService extends BaseService
{
    use CloudflareR2;

    public function __construct(private PaymentMethodRepository $paymentMethodRepository) {}

    public function execute(array $data, ?string $id = null): Result
    {
        $uploaded = [];

        try {
            $userId = (string) auth()->id();
            $payload = [
                'name' => trim($data['name']),
                'account_number' => $data['account_number'] ?? null,
                'account_holder' => $data['account_holder'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ];

            $current = $id ? $this->paymentMethodRepository->getById($id) : null;
            if ($id && (! $current || (string) $current->owner_id !== $userId)) {
                return Result::failure(error: 'No encontramos esa cuenta.', code: 404);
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
                } elseif ($current && ! empty($data['remove_'.$field])) {
                    $payload[$field.'_url'] = null;
                    $payload[$field.'_uploaded_at'] = null;
                }
            }

            if ($current) {
                $method = $this->paymentMethodRepository->update($id, $payload);
                foreach (array_keys(PaymentMethod::IMAGES) as $field) {
                    $before = $current->{$field.'_url'};
                    if ($before && $before !== $method->{$field.'_url'}) {
                        $this->deleteFile($before);
                    }
                }
            } else {
                $method = $this->paymentMethodRepository->create([
                    ...$payload,
                    'is_system' => false,
                    'owner_id' => $userId,
                    'require_proof' => false,
                    'sort' => $this->paymentMethodRepository->nextSort(),
                ]);
            }

            return Result::success(
                message: $id ? 'Cuenta actualizada.' : 'Cuenta agregada: ya la puedes usar al cobrar, prestar y gastar.',
                data: (new PaymentMethodResource($this->paymentMethodRepository->getById($method->id)))->resolve(),
                code: $id ? 200 : 201,
            );
        } catch (\Throwable $th) {
            array_map(fn ($url) => $this->deleteFile($url), $uploaded);

            return Result::failure(error: 'No pudimos guardar la cuenta.', message: $th->getMessage());
        }
    }
}
