<?php

namespace App\Http\Modules\Push\Gateways;

use App\Http\Modules\Push\Contracts\PushGatewayInterface;
use App\Http\Modules\Push\Support\PushMessage;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\ApnsConfig;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

/** Firebase Cloud Messaging: Android directo, iOS por la llave de APNs. Hasta 500 tokens por llamada. */
class FirebasePushGateway implements PushGatewayInterface
{
    private const BATCH = 500;

    public function __construct(private Messaging $messaging) {}

    public function send(PushMessage $message, array $tokens): array
    {
        $cloudMessage = $this->build($message);
        $gone = [];

        foreach (array_chunk(array_values($tokens), self::BATCH) as $batch) {
            $report = $this->messaging->sendMulticast($cloudMessage, $batch);
            $gone = [...$gone, ...$report->invalidTokens(), ...$report->unknownTokens()];
        }

        return array_values(array_unique($gone));
    }

    private function build(PushMessage $message): CloudMessage
    {
        // APNs no acepta una clave de más de 64 bytes.
        $collapseId = substr($message->collapseKey, 0, 64);

        return CloudMessage::new()
            ->withNotification(Notification::create($message->title, $message->body))
            ->withData(array_filter(['route' => $message->route, 'badge' => $message->badge === null ? null : (string) $message->badge], fn ($value) => $value !== null))
            ->withAndroidConfig(AndroidConfig::fromArray([
                'priority' => 'high',
                'collapse_key' => $collapseId,
                'notification' => array_filter([
                    'tag' => $collapseId,
                    'sound' => 'default',
                    // Los launchers que muestran número en el ícono lo toman de aquí.
                    'notification_count' => $message->badge,
                ], fn ($value) => $value !== null),
            ]))
            ->withApnsConfig(ApnsConfig::fromArray([
                'headers' => ['apns-priority' => '10', 'apns-collapse-id' => $collapseId],
                'payload' => ['aps' => array_filter([
                    'sound' => 'default',
                    'thread-id' => $collapseId,
                    'badge' => $message->badge,
                ], fn ($value) => $value !== null)],
            ]));
    }
}
