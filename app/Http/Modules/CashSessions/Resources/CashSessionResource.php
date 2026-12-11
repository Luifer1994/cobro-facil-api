<?php

namespace App\Http\Modules\CashSessions\Resources;

use App\Http\Modules\CashSessions\Models\CashSession;
use App\Http\Modules\CashSessions\Support\CashAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Una caja con su cuenta: la guardada al cerrar o, si sigue abierta, la de este momento (`$live`). */
class CashSessionResource extends JsonResource
{
    public function __construct($resource, private ?array $live = null)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $open = $this->status === CashSession::STATUS_OPEN;
        $totals = $open ? $this->live : $this->totals;
        $expected = $open ? ($totals ? CashAccount::expected($this->base_amount, $totals) : null) : $this->expected_cash;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'collector' => $this->whenLoaded('collector', fn () => ['id' => $this->collector->id, 'name' => $this->collector->name, 'phone' => $this->collector->phone]),
            'route' => $this->whenLoaded('route', fn () => $this->route ? ['id' => $this->route->id, 'name' => $this->route->name, 'color' => $this->route->color] : null),
            'user_id' => $this->user_id,
            'collection_route_id' => $this->collection_route_id,
            'base_amount' => $this->base_amount,
            'opened_at' => $this->opened_at?->toIso8601String(),
            'opened_by' => $this->whenLoaded('opener', fn () => $this->opener?->name),
            'open_note' => $this->open_note,
            'top_ups' => $this->whenLoaded('topUps', fn () => $this->topUps->map(fn ($topUp) => [
                'id' => $topUp->id, 'amount' => $topUp->amount, 'note' => $topUp->note, 'by' => $topUp->creator?->name, 'at' => $topUp->created_at?->toIso8601String(),
                'payment_method_id' => $topUp->payment_method_id, 'method' => $topUp->paymentMethod?->name ?? 'Efectivo',
            ])->values()),
            'totals' => $totals,
            // Por cuenta: la base y, ya liquidada, lo esperado, lo que tenía, lo que entregó (y a dónde) y lo que le quedó.
            'accounts' => $this->whenLoaded('accounts', fn () => $this->accounts->map(fn ($account) => [
                'payment_method_id' => $account->payment_method_id,
                'name' => $account->paymentMethod?->name,
                'is_system' => (bool) $account->paymentMethod?->is_system,
                'logo_url' => $account->paymentMethod?->logo_url,
                'base_amount' => $account->base_amount,
                'expected' => $account->expected,
                'counted' => $account->counted,
                'delivered' => $account->delivered,
                'delivered_to_id' => $account->delivered_to_id,
                'delivered_to' => $account->deliveredTo?->name,
                'kept' => $account->kept,
            ])->sortByDesc('is_system')->values()),
            'expected_cash' => $expected,
            'counted_cash' => $this->counted_cash,
            'difference' => $this->difference,
            'closed_at' => $this->closed_at?->toIso8601String(),
            'closed_by' => $this->whenLoaded('closer', fn () => $this->closer?->name),
            'close_note' => $this->close_note,
        ];
    }
}
