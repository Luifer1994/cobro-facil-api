<?php

namespace App\Http\Modules\Push\Support;

use App\Http\Modules\Push\Contracts\PushNotification;
use App\Http\Modules\Push\Jobs\SendPushJob;
use App\Http\Modules\Users\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * La única puerta de salida de las notificaciones: solo a cuentas activas de un negocio. Nunca rompe la acción que la causó
 * (prestar, aprobar): si algo falla, se registra y sigue.
 */
class Push
{
    /** Envía un aviso (o nada, si no aplica). Nunca lanza: lo que falle se registra. */
    public static function notify(?PushNotification $notification): void
    {
        if ($notification === null) {
            return;
        }

        try {
            self::send($notification->recipients(), $notification->message());
        } catch (\Throwable $th) {
            Log::warning('No se pudo preparar la notificación', ['notification' => $notification::class, 'error' => $th->getMessage()]);
        }
    }

    /** @param  User|iterable<int, User>|null  $recipients */
    public static function send(User|iterable|null $recipients, PushMessage $message): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        try {
            $userIds = Collection::wrap($recipients instanceof User ? [$recipients] : ($recipients ?? []))
                ->filter(fn ($user): bool => $user instanceof User && $user->is_active)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->unique()
                ->values()
                ->all();

            if ($userIds !== []) {
                SendPushJob::dispatch($userIds, $message->toArray());
            }
        } catch (\Throwable $th) {
            Log::warning('No se pudo enviar la notificación', ['title' => $message->title, 'error' => $th->getMessage()]);
        }
    }
}
