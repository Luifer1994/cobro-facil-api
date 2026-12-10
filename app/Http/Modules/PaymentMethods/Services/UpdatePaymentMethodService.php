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
        $newPath = null;

        try {
            $current = $this->paymentMethodRepository->getById($id);
            if (! $current) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            // El efectivo siempre está activo y no lleva cuenta ni QR.
            if ($current->isCash()) {
                $method = $this->paymentMethodRepository->update($id, [
                    'require_proof' => (bool) ($data['require_proof'] ?? $current->require_proof),
                ]);

                return Result::success(message: self::MESSAGE_UPDATED_SUCCESS, data: (new PaymentMethodResource($method))->resolve());
            }

            // Los interruptores del listado mandan un solo campo: lo que no llega se conserva.
            $payload = [
                'require_proof' => (bool) ($data['require_proof'] ?? $current->require_proof),
                'is_active' => (bool) ($data['is_active'] ?? $current->is_active),
            ];
            foreach (['account_number', 'account_holder', 'breb_key'] as $field) {
                if (array_key_exists($field, $data)) {
                    $payload[$field] = $data[$field];
                }
            }
            if ($current->type === PaymentMethod::OTHER && ! empty($data['name'])) {
                $payload['name'] = trim($data['name']);
            }

            $qr = $data['qr'] ?? null;
            if ($qr instanceof UploadedFile) {
                $newPath = $qr->store('payment-methods', 'local');
                $payload['qr_path'] = $newPath;
                $payload['qr_uploaded_at'] = now();
            } elseif (! empty($data['remove_qr'])) {
                $payload['qr_path'] = null;
                $payload['qr_uploaded_at'] = null;
            }

            $method = $this->paymentMethodRepository->update($id, $payload);

            if ($current->qr_path && $current->qr_path !== $method->qr_path) {
                Storage::disk('local')->delete($current->qr_path);
            }

            return Result::success(message: self::MESSAGE_UPDATED_SUCCESS, data: (new PaymentMethodResource($method))->resolve());
        } catch (\Throwable $th) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }

            return Result::failure(error: self::MESSAGE_UPDATED_FAILURE, message: $th->getMessage());
        }
    }
}
