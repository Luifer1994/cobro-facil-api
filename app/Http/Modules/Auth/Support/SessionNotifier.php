<?php

namespace App\Http\Modules\Auth\Support;

use App\Http\Modules\Auth\Events\SessionChanged;
use Illuminate\Support\Facades\Log;

/**
 * Avisa en tiempo real que la sesión de alguien cambió (permisos, rol, rutas, acceso).
 * Se llama después del commit. Si Reverb no responde, el cambio ya está guardado: la app lo toma en su próxima consulta a `auth/me`.
 */
class SessionNotifier
{
    public const USER_UPDATED = 'user-updated';

    public const USER_DISABLED = 'user-disabled';

    public const ROLE_UPDATED = 'role-updated';

    public const ROUTES_UPDATED = 'routes-updated';

    public static function userChannel(string $tenantId, string $userId): string
    {
        return "tenant.{$tenantId}.user.{$userId}";
    }

    public static function tenantChannel(string $tenantId): string
    {
        return "tenant.{$tenantId}";
    }

    public function user(string $userId, string $reason): void
    {
        $tenantId = $this->tenantId();
        if ($tenantId) {
            $this->send(new SessionChanged(self::userChannel($tenantId, $userId), $reason));
        }
    }

    /** A todos los del negocio; con `roles`, la app solo reacciona si tiene alguno. */
    public function tenant(string $reason, array $roles = []): void
    {
        $tenantId = $this->tenantId();
        if ($tenantId) {
            $this->send(new SessionChanged(self::tenantChannel($tenantId), $reason, array_values($roles)));
        }
    }

    private function tenantId(): ?string
    {
        return tenancy()->initialized ? (string) tenancy()->tenant->getTenantKey() : null;
    }

    private function send(SessionChanged $event): void
    {
        try {
            broadcast($event);
        } catch (\Throwable $th) {
            Log::warning('No se pudo avisar el cambio de sesión por Reverb', ['channel' => $event->channel, 'error' => $th->getMessage()]);
        }
    }
}
