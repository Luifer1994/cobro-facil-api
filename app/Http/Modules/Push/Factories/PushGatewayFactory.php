<?php

namespace App\Http\Modules\Push\Factories;

use App\Http\Modules\Push\Contracts\PushGatewayInterface;
use App\Http\Modules\Push\Gateways\FirebasePushGateway;
use App\Http\Modules\Push\Gateways\NullPushGateway;
use Kreait\Firebase\Factory;

/**
 * Firebase cuando hay credenciales en el .env (`FIREBASE_CREDENTIALS`); si no, las
 * notificaciones se saltan en silencio y el resto sigue igual.
 */
class PushGatewayFactory
{
    public static function make(): PushGatewayInterface
    {
        $credentials = trim((string) config('services.firebase.credentials'));

        if ($credentials === '') {
            return new NullPushGateway;
        }

        $serviceAccount = self::serviceAccount($credentials);

        if (is_string($serviceAccount) && ! is_file($serviceAccount)) {
            report(new \RuntimeException("No está el archivo de Firebase en {$serviceAccount}: notificaciones apagadas."));

            return new NullPushGateway;
        }

        return new FirebasePushGateway((new Factory)->withServiceAccount($serviceAccount)->createMessaging());
    }

    /**
     * La cuenta de servicio como venga: `base64:` + el JSON (una línea en el .env), el JSON
     * mismo o la ruta del archivo (relativa a la raíz del proyecto).
     *
     * @return array<string, mixed>|string
     */
    private static function serviceAccount(string $credentials): array|string
    {
        if (str_starts_with($credentials, 'base64:')) {
            return json_decode(base64_decode(substr($credentials, 7), true) ?: '', true, flags: JSON_THROW_ON_ERROR);
        }

        if (str_starts_with($credentials, '{')) {
            return json_decode($credentials, true, flags: JSON_THROW_ON_ERROR);
        }

        return str_starts_with($credentials, '/') ? $credentials : base_path($credentials);
    }
}
