<?php

namespace App\Http\Modules\Loans\Notifications;

use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Push\Contracts\PushNotification;
use App\Http\Modules\Push\Support\PushMessage;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Support\Money;

/** Un crédito pasó el tope de quien lo pidió: avisa a quienes pueden aprobar en esa ruta (menos a quien lo pidió). */
class LoanPendingApprovalNotification implements PushNotification
{
    public function __construct(private Loan $loan) {}

    public function recipients(): iterable
    {
        return app(UserRepository::class)
            ->getActiveWithPermissionOnRoute('loans-approve', (string) $this->loan->collection_route_id)
            ->reject(fn ($user) => (string) $user->id === (string) $this->loan->created_by);
    }

    public function message(): PushMessage
    {
        $this->loan->loadMissing(['client:id,name', 'creator:id,name', 'route:id,name']);
        $who = $this->loan->creator?->name ?? 'Alguien';
        $client = $this->loan->client?->name ?? 'un cliente';

        return new PushMessage(
            title: "Crédito por aprobar · {$this->loan->route?->name}",
            body: "{$who} quiere prestar ".Money::format($this->loan->amount)." a {$client}.",
            route: "/loans/{$this->loan->id}",
            collapseKey: "loan-{$this->loan->id}",
        );
    }
}
