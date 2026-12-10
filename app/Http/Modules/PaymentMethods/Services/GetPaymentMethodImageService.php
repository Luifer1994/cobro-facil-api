<?php

namespace App\Http\Modules\PaymentMethods\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Support\Result;
use Illuminate\Support\Facades\Storage;

/** Ruta absoluta del logo o del QR (privados: los pide la app con el token). */
class GetPaymentMethodImageService extends BaseService
{
    public function __construct(private PaymentMethodRepository $paymentMethodRepository) {}

    /** @param  'logo'|'qr'  $image */
    public function execute(string $id, string $image): Result
    {
        try {
            $method = $this->paymentMethodRepository->getById($id);
            $path = $method?->{PaymentMethod::IMAGES[$image]};
            $disk = Storage::disk('local');

            if (! $path || ! $disk->exists($path)) {
                return Result::failure(error: 'Este medio de pago no tiene esa imagen', code: 404);
            }

            return Result::success(data: $disk->path($path));
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
