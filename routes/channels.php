<?php

use App\Http\Modules\Users\Models\User;
use Illuminate\Support\Facades\Broadcast;

$inTenant = fn (string $tenantId): bool => tenancy()->initialized && (string) tenancy()->tenant->getTenantKey() === $tenantId;

Broadcast::channel('tenant.{tenantId}', fn (User $user, string $tenantId) => $inTenant($tenantId) && $user->is_active, ['guards' => ['api']]);

Broadcast::channel('tenant.{tenantId}.user.{userId}', fn (User $user, string $tenantId, string $userId) => $inTenant($tenantId) && (string) $user->id === $userId, ['guards' => ['api']]);
