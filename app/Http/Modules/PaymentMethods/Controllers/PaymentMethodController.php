<?php

namespace App\Http\Modules\PaymentMethods\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\PaymentMethods\Requests\CreatePaymentMethodRequest;
use App\Http\Modules\PaymentMethods\Requests\GetAllPaymentMethodRequest;
use App\Http\Modules\PaymentMethods\Requests\UpdatePaymentMethodRequest;
use App\Http\Modules\PaymentMethods\Services\CreatePaymentMethodService;
use App\Http\Modules\PaymentMethods\Services\GetAllPaymentMethodService;
use App\Http\Modules\PaymentMethods\Services\GetPaymentMethodQrService;
use App\Http\Modules\PaymentMethods\Services\UpdatePaymentMethodService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentMethodController extends BaseController
{
    public function __construct(
        protected GetAllPaymentMethodService $getAllPaymentMethodService,
        protected CreatePaymentMethodService $createPaymentMethodService,
        protected UpdatePaymentMethodService $updatePaymentMethodService,
        protected GetPaymentMethodQrService $getPaymentMethodQrService,
    ) {}

    public function getAll(GetAllPaymentMethodRequest $request): JsonResponse
    {
        return $this->response($this->getAllPaymentMethodService->execute($request->validated()));
    }

    public function store(CreatePaymentMethodRequest $request): JsonResponse
    {
        return $this->response($this->createPaymentMethodService->execute($request->validated()));
    }

    public function update(UpdatePaymentMethodRequest $request, string $id): JsonResponse
    {
        return $this->response($this->updatePaymentMethodService->execute($id, $request->validated()));
    }

    public function qr(string $id): BinaryFileResponse|JsonResponse
    {
        return $this->file($this->getPaymentMethodQrService->execute($id));
    }
}
