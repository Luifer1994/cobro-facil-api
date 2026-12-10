<?php

namespace App\Http\Modules\Loans\Notifications;

use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Push\Contracts\PushNotification;
use App\Http\Modules\Push\Support\PushMessage;
use App\Support\Money;

/** Aprobaron o rechazaron un crédito: le avisa a quien lo pidió (si no fue él mismo quien lo revisó). */
class LoanReviewedNotification implements PushNotification
{
    public function __construct(private Loan $loan) {}

    public function recipients(): iterable
    {
        $this->loan->loadMissing('creator');
        $creator = $this->loan->creator;

        return $creator && (string) $creator->id !== (string) $this->loan->reviewed_by ? [$creator] : [];
    }

    public function message(): PushMessage
    {
        $this->loan->loadMissing('client:id,name');
        $client = $this->loan->client?->name ?? 'tu cliente';
        $amount = Money::format($this->loan->amount);
        $approved = $this->loan->status === Loan::STATUS_ACTIVE;

        return new PushMessage(
            title: $approved ? "Crédito {$this->loan->code()} aprobado" : "Crédito {$this->loan->code()} rechazado",
            body: $approved
                ? "Ya puedes entregar {$amount} a {$client}."
                : "{$client} · {$amount}. Motivo: {$this->loan->rejection_reason}",
            route: "/loans/{$this->loan->id}",
            collapseKey: "loan-{$this->loan->id}",
        );
    }
}
