<?php

namespace App\Http\Modules\PaymentMethods\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\PaymentMethods\Resources\PaymentMethodResource;
use App\Support\Result;

/** Crea (sin `id`) o cambia una cuenta personal de quien la registra. Solo puede tocar las suyas. */
class SaveOwnPaymentMethodService extends BaseService
{
    public function __construct(private PaymentMethodRepository $paymentMethodRepository) {}

    public function execute(array $data, ?string $id = null): Result
    {
        try {
            $userId = (string) auth()->id();
            $payload = [
                'name' => trim($data['name']),
                'account_number' => $data['account_number'] ?? null,
                'account_holder' => $data['account_holder'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ];

            if ($id) {
                $current = $this->paymentMethodRepository->getById($id);
                if (! $current || (string) $current->owner_id !== $userId) {
                    return Result::failure(error: 'No encontramos esa cuenta.', code: 404);
                }
                $method = $this->paymentMethodRepository->update($id, $payload);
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
            return Result::failure(error: 'No pudimos guardar la cuenta.', message: $th->getMessage());
        }
    }
}
