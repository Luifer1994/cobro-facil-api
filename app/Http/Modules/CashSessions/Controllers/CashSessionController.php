<?php

namespace App\Http\Modules\CashSessions\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\CashSessions\Requests\CloseCashSessionRequest;
use App\Http\Modules\CashSessions\Requests\GetCashBoardRequest;
use App\Http\Modules\CashSessions\Requests\OpenCashSessionRequest;
use App\Http\Modules\CashSessions\Requests\TopUpCashSessionRequest;
use App\Http\Modules\CashSessions\Services\CloseCashSessionService;
use App\Http\Modules\CashSessions\Services\GetAllCashSessionService;
use App\Http\Modules\CashSessions\Services\GetCashBoardService;
use App\Http\Modules\CashSessions\Services\GetCashSessionService;
use App\Http\Modules\CashSessions\Services\OpenCashSessionService;
use App\Http\Modules\CashSessions\Services\TopUpCashSessionService;
use Illuminate\Http\JsonResponse;

class CashSessionController extends BaseController
{
    public function __construct(
        protected GetCashBoardService $getCashBoardService,
        protected GetAllCashSessionService $getAllCashSessionService,
        protected GetCashSessionService $getCashSessionService,
        protected OpenCashSessionService $openCashSessionService,
        protected TopUpCashSessionService $topUpCashSessionService,
        protected CloseCashSessionService $closeCashSessionService,
    ) {}

    public function board(GetCashBoardRequest $request): JsonResponse
    {
        return $this->response($this->getCashBoardService->execute($request->validated()));
    }

    public function getAll(GetCashBoardRequest $request): JsonResponse
    {
        return $this->response($this->getAllCashSessionService->execute($request->validated()));
    }

    public function show(string $id): JsonResponse
    {
        return $this->response($this->getCashSessionService->execute($id));
    }

    public function open(OpenCashSessionRequest $request): JsonResponse
    {
        return $this->response($this->openCashSessionService->execute($request->validated()));
    }

    public function topUp(TopUpCashSessionRequest $request, string $id): JsonResponse
    {
        return $this->response($this->topUpCashSessionService->execute($id, $request->validated()));
    }

    public function close(CloseCashSessionRequest $request, string $id): JsonResponse
    {
        return $this->response($this->closeCashSessionService->execute($id, $request->validated()));
    }
}
