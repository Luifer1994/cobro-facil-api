<?php

namespace App\Http\Modules\Sync\Support;

use App\Http\Modules\Clients\Resources\ClientResource;
use App\Http\Modules\CollectionRoutes\Resources\CollectionRouteResource;
use App\Http\Modules\Expenses\Resources\ExpenseCategoryResource;
use App\Http\Modules\Expenses\Resources\ExpenseResource;
use App\Http\Modules\Loans\Resources\LoanResource;
use App\Http\Modules\PaymentMethods\Resources\PaymentMethodResource;
use App\Http\Modules\Payments\Models\CollectionVisit;
use App\Http\Modules\Payments\Resources\PaymentResource;
use App\Http\Modules\Payments\Resources\VisitNoteResource;
use App\Http\Modules\Settings\Resources\BusinessSettingResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * La forma en que cada registro baja al celular: el Resource de siempre (lo que ya pintan las pantallas) más los ids
 * crudos y `sync_version`. La usan el pull y la respuesta del push, así nunca se separan.
 */
class SyncSerializer
{
    public function __construct(private int $overdueAfter = 3) {}

    /** @param  array<string, Collection>  $tables */
    public function tables(array $tables): array
    {
        return collect($tables)->map(fn (Collection $rows, string $table) => $rows->map(fn (Model $row) => $this->{$this->method($table)}($row))->values()->all())->all();
    }

    public function loan(Model $loan): array
    {
        return [
            ...(new LoanResource($loan, $this->overdueAfter, withInstallments: true))->resolve(),
            'client_id' => $loan->client_id,
            'collection_route_id' => $loan->collection_route_id,
            'renewed_from_id' => $loan->renewed_from_id,
            'created_by_id' => $loan->created_by,
            'sync_version' => (int) $loan->sync_version,
        ];
    }

    public function client(Model $client): array
    {
        return [...(new ClientResource($client))->resolve(), 'created_by_id' => $client->created_by, 'sync_version' => (int) $client->sync_version];
    }

    public function payment(Model $payment): array
    {
        return [
            ...(new PaymentResource($payment))->resolve(),
            'loan_id' => $payment->loan_id,
            'client_id' => $payment->client_id,
            'collection_route_id' => $payment->collection_route_id,
            'payment_method_id' => $payment->payment_method_id,
            'collected_by_id' => $payment->collected_by,
            'latitude' => $payment->latitude !== null ? (float) $payment->latitude : null,
            'longitude' => $payment->longitude !== null ? (float) $payment->longitude : null,
            'location_accuracy' => $payment->location_accuracy,
            'sync_version' => (int) $payment->sync_version,
        ];
    }

    public function visit(Model $visit): array
    {
        return [
            'id' => $visit->id,
            'loan_id' => $visit->loan_id,
            'client_id' => $visit->client_id,
            'collection_route_id' => $visit->collection_route_id,
            'reason' => $visit->reason,
            'reason_label' => CollectionVisit::REASONS[$visit->reason] ?? $visit->reason,
            'note' => $visit->note,
            'latitude' => $visit->latitude !== null ? (float) $visit->latitude : null,
            'longitude' => $visit->longitude !== null ? (float) $visit->longitude : null,
            'distance_meters' => $visit->distance_meters,
            'visited_by_id' => $visit->visited_by,
            'recorded_at' => $visit->recorded_at?->toIso8601String(),
            'sync_version' => (int) $visit->sync_version,
        ];
    }

    public function expense(Model $expense): array
    {
        return [...(new ExpenseResource($expense))->resolve(), 'sync_version' => (int) $expense->sync_version];
    }

    public function expenseCategory(Model $category): array
    {
        return [...(new ExpenseCategoryResource($category))->resolve(), 'sync_version' => (int) $category->sync_version];
    }

    public function paymentMethod(Model $method): array
    {
        return [...(new PaymentMethodResource($method))->resolve(), 'sort' => $method->sort, 'sync_version' => (int) $method->sync_version];
    }

    public function setting(Model $setting): array
    {
        return [...(new BusinessSettingResource($setting))->resolve(), 'id' => $setting->id, 'sync_version' => (int) $setting->sync_version];
    }

    public function route(Model $route): array
    {
        return [...(new CollectionRouteResource($route))->resolve(), 'sync_version' => (int) $route->sync_version];
    }

    public function cashSession(Model $session): array
    {
        return [
            'id' => $session->id,
            'collection_route_id' => $session->collection_route_id,
            'user_id' => $session->user_id,
            'status' => $session->status,
            'base_amount' => $session->base_amount,
            'top_ups' => (int) $session->topUps->sum('amount'),
            // Por cuenta (efectivo y sus cuentas personales): la base y las recargas, para su caja sin señal.
            'accounts' => $session->accounts->map(fn ($account) => [
                'payment_method_id' => $account->payment_method_id,
                'base_amount' => (int) $account->base_amount,
                'top_ups' => (int) $session->topUps->filter(fn ($topUp) => (string) ($topUp->payment_method_id ?? '') === (string) $account->payment_method_id
                    || ($topUp->payment_method_id === null && $account->paymentMethod?->is_system))->sum('amount'),
            ])->values()->all(),
            'opened_at' => $session->opened_at?->toIso8601String(),
            'closed_at' => $session->closed_at?->toIso8601String(),
            'expected_cash' => $session->expected_cash,
            'counted_cash' => $session->counted_cash,
            'difference' => $session->difference,
            'sync_version' => (int) $session->sync_version,
        ];
    }

    public function visitNote(Model $note): array
    {
        return [...(new VisitNoteResource($note))->resolve(), 'sync_version' => (int) $note->sync_version];
    }

    private function method(string $table): string
    {
        return match ($table) {
            'loans' => 'loan',
            'clients' => 'client',
            'payments' => 'payment',
            'visits' => 'visit',
            'expenses' => 'expense',
            'expense_categories' => 'expenseCategory',
            'payment_methods' => 'paymentMethod',
            'settings' => 'setting',
            'routes' => 'route',
            'visit_notes' => 'visitNote',
            'cash_sessions' => 'cashSession',
        };
    }
}
