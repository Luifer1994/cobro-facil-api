<?php

namespace App\Http\Modules\Push\Contracts;

use App\Http\Modules\Push\Support\PushMessage;
use App\Http\Modules\Users\Models\User;

/**
 * Un aviso al celular: a quién va y qué dice. Cada aviso nuevo es una clase que implementa
 * esto (ver Loans/Notifications); el envío, la cola y Firebase no cambian.
 */
interface PushNotification
{
    /** @return iterable<int, User> */
    public function recipients(): iterable;

    public function message(): PushMessage;
}
