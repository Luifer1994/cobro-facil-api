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
        $qrPath = null;

        try {
            $qr = $data['qr'] ?? null;
            // El disco local ya queda dentro de la carpeta del negocio (tenancy de archivos).
            $qrPath = $qr instanceof UploadedFile ? $qr->store('payment-methods', 'local') : null;

            $method = $this->paymentMethodRepository->create([
                'type' => $data['type'],
                'name' => $data['type'] === PaymentMethod::OTHER ? trim($data['name']) : PaymentMethod::TYPES[$data['type']],
                'account_number' => $data['account_number'] ?? null,
                'account_holder' => $data['account_holder'] ?? null,
                'breb_key' => $data['breb_key'] ?? null,
                'qr_path' => $qrPath,
                'qr_uploaded_at' => $qrPath ? now() : null,
                'require_proof' => (bool) ($data['require_proof'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort' => $this->paymentMethodRepository->nextSort(),
            ]);

            return Result::success(message: self::MESSAGE_CREATED_SUCCESS, data: (new PaymentMethodResource($method))->resolve());
        } catch (\Throwable $th) {
            if ($qrPath) {
                Storage::disk('local')->delete($qrPath);
            }

            return Result::failure(error: self::MESSAGE_CREATED_FAILURE, message: $th->getMessage());
        }
    }
}
