<?php

namespace App\Http\Modules\PaymentMethods\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Support\Result;
use Illuminate\Support\Facades\Storage;

/** Ruta absoluta de la imagen del QR (privada: la pide la app con el token). */
class GetPaymentMethodQrService extends BaseService
{
    public function __construct(private PaymentMethodRepository $paymentMethodRepository) {}

    public function execute(string $id): Result
    {
        try {
            $method = $this->paymentMethodRepository->getById($id);
            $disk = Storage::disk('local');

            if (! $method?->qr_path || ! $disk->exists($method->qr_path)) {
                return Result::failure(error: 'Este medio de pago no tiene QR', code: 404);
            }

            return Result::success(data: $disk->path($method->qr_path));
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
