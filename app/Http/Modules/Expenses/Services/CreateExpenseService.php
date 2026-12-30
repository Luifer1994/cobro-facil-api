<?php

namespace App\Http\Modules\Expenses\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Services\EnsureCashOpenService;
use App\Http\Modules\Expenses\Models\Expense;
use App\Http\Modules\Expenses\Repositories\ExpenseCategoryRepository;
use App\Http\Modules\Expenses\Repositories\ExpenseRepository;
use App\Http\Modules\Expenses\Resources\ExpenseResource;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Support\BusinessDate;
use App\Support\DeviceTime;
use App\Support\Money;
use App\Support\Result;
use App\Traits\CloudflareR2;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Registra un gasto de la ruta activa: la categoría debe estar activa, la foto si la categoría la pide y no pasar el tope
 * diario de la categoría en la ruta (el día es el de la hora real del gasto). Si el mismo id ya llegó, lo devuelve.
 */
class CreateExpenseService extends BaseService
{
    use CloudflareR2;

    public function __construct(
        private ExpenseRepository $expenseRepository,
        private ExpenseCategoryRepository $categoryRepository,
        private EnsureCashOpenService $ensureCashOpenService,
        private PaymentMethodRepository $paymentMethodRepository,
    ) {}

    public function execute(array $data): Result
    {
        $evidenceUrl = null;

        try {
            if (! empty($data['id']) && ($existing = $this->expenseRepository->getById($data['id']))) {
                return Result::success(message: 'Este gasto ya estaba registrado.', data: (new ExpenseResource($existing))->resolve());
            }

            $routeId = app('active_route_id');
            $category = $this->categoryRepository->getById($data['expense_category_id']);
            if (! $category || ! $category->is_active) {
                return Result::failure(error: 'Esa categoría de gasto no está activa.', code: 422);
            }

            $evidence = $data['evidence'] ?? null;
            if ($category->requires_photo && ! $evidence instanceof UploadedFile) {
                return Result::failure(error: "Para {$category->name} toma la foto del recibo.", code: 422);
            }

            $amount = (int) $data['amount'];
            $payments = $this->payments($data['payments'] ?? [], $amount);
            if (is_string($payments)) {
                return Result::failure(error: $payments, code: 422);
            }
            $recordedAt = DeviceTime::accept($data['recorded_at'] ?? null);
            $cash = $this->ensureCashOpenService->execute($recordedAt);
            if (! $cash->isSuccess()) {
                return $cash;
            }
            if ($category->daily_cap !== null) {
                [$from, $to] = BusinessDate::range(BusinessDate::of($recordedAt));
                $spent = $this->expenseRepository->spentInCategory($routeId, $category->id, $from, $to);
                if ($spent + $amount > $category->daily_cap) {
                    $left = max(0, $category->daily_cap - $spent);

                    return Result::failure(
                        error: "{$category->name} tiene tope de ".Money::format($category->daily_cap).' al día: '.($left ? 'te quedan '.Money::format($left).'.' : 'ya se usó todo.'),
                        code: 422,
                    );
                }
            }

            if ($evidence instanceof UploadedFile) {
                $upload = $this->uploadOptimizedImageToR2($evidence, Expense::BUCKET_FOLDER, Expense::EVIDENCE_MAX_WIDTH, Expense::EVIDENCE_QUALITY);
                if (! $upload['success']) {
                    return Result::failure(error: 'No pudimos subir la foto. Intenta de nuevo.');
                }
                $evidenceUrl = $upload['url'];
            }

            $expense = $this->expenseRepository->record([
                'id' => $data['id'] ?? (string) Str::uuid7(),
                'collection_route_id' => $routeId,
                'expense_category_id' => $category->id,
                'amount' => $amount,
                'note' => isset($data['note']) ? trim($data['note']) ?: null : null,
                'evidence_url' => $evidenceUrl,
                'latitude' => isset($data['latitude']) ? (float) $data['latitude'] : null,
                'longitude' => isset($data['longitude']) ? (float) $data['longitude'] : null,
                'spent_by' => auth()->id(),
                'recorded_at' => $recordedAt,
                'status' => Expense::STATUS_VALID,
            ], $payments);

            return Result::success(message: "Gasto de {$category->name} por ".Money::format($amount).' registrado.', data: (new ExpenseResource($expense))->resolve(), code: 201);
        } catch (\Throwable $th) {
            if ($evidenceUrl) {
                $this->deleteFile($evidenceUrl);
            }

            return Result::failure(error: 'No pudimos registrar el gasto.', message: $th->getMessage());
        }
    }

    /**
     * Con qué se pagó: medios activos que sumen justo el valor del gasto. Sin partes, todo en efectivo.
     *
     * @return array<int, array{payment_method_id:string, amount:int}>|string el mensaje si no cuadra
     */
    private function payments(array $parts, int $amount): array|string
    {
        $parts = array_values(array_filter(array_map(fn (array $part) => [
            'payment_method_id' => (string) $part['payment_method_id'],
            'amount' => (int) $part['amount'],
        ], $parts), fn (array $part) => $part['amount'] > 0));

        if ($parts === []) {
            return [['payment_method_id' => (string) $this->paymentMethodRepository->ensureCash()->id, 'amount' => $amount]];
        }

        // Se gasta desde lo que tiene en sus manos (efectivo y sus cuentas personales).
        $userId = (string) auth()->id();
        $business = (bool) auth()->user()?->can('cash-settle');
        foreach ($parts as $part) {
            if (! $this->paymentMethodRepository->usableBy($part['payment_method_id'], $userId, 'spend', $business)) {
                return 'Ese medio no es tuyo: paga el gasto con tu efectivo o tus cuentas.';
            }
        }

        $sum = array_sum(array_column($parts, 'amount'));

        return $sum === $amount ? $parts : 'Los medios suman '.Money::format($sum).' y el gasto es de '.Money::format($amount).'.';
    }
}
