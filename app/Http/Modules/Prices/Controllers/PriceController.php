<?php

namespace App\Http\Modules\Prices\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Prices\Services\GetPricesService;
use Illuminate\Http\JsonResponse;

class PriceController extends BaseController
{
    public function __construct(protected GetPricesService $getPricesService) {}

    /** Público: lo muestra la página. */
    public function getAll(): JsonResponse
    {
        return $this->response($this->getPricesService->execute());
    }
}
