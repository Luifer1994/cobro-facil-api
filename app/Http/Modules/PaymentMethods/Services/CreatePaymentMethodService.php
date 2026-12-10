<?php

namespace App\Http\Modules\PaymentMethods\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\PaymentMethods\Resources\PaymentMethodResource;
use App\Support\Result;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CreatePaymentMethodService extends BaseService
{
    public function __construct(private PaymentMethodRepository $paymentMethodRepository) {}

    public function execute(array $data): Result
    {
        $stored = [];

        try {
            $payload = [
                'name' => trim($data['name']),
                'is_system' => false,
                'account_number' => $data['account_number'] ?? null,
                'account_holder' => $data['account_holder'] ?? null,
                'require_proof' => (bool) ($data['require_proof'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort' => $this->paymentMethodRepository->nextSort(),
            ];

            // El disco local ya queda dentro de la carpeta del negocio (tenancy de archivos).
            foreach (PaymentMethod::IMAGES as $field => $column) {
                $file = $data[$field] ?? null;
                if ($file instanceof UploadedFile) {
                    $stored[] = $payload[$column] = $file->store('payment-methods', 'local');
                    $payload[$field.'_uploaded_at'] = now();
                }
            }

            $method = $this->paymentMethodRepository->create($payload);

            return Result::success(message: self::MESSAGE_CREATED_SUCCESS, data: (new PaymentMethodResource($method))->resolve());
        } catch (\Throwable $th) {
            Storage::disk('local')->delete($stored);

            return Result::failure(error: self::MESSAGE_CREATED_FAILURE, message: $th->getMessage());
        }
    }
}
