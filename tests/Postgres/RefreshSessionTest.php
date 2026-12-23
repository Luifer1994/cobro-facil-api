<?php

namespace Tests\Postgres;

use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tymon\JWTAuth\Facades\JWTAuth;

/** La sesión dura una hora y la app la renueva sola: tiene que poder hacerlo cuando ya venció. */
class RefreshSessionTest extends PostgresTestCase
{
    private function tokenFrom(int $minutesAgo, array $claims = []): string
    {
        $this->travel(-$minutesAgo)->minutes();
        $token = JWTAuth::claims($claims)->fromUser($this->user);
        $this->travelBack();

        return $token;
    }

    private function refresh(string $token): TestResponse
    {
        auth('api')->forgetUser();

        return $this->postJson('/api/auth/refresh', [], ['Authorization' => "Bearer {$token}"]);
    }

    public function test_una_sesion_vencida_se_renueva(): void
    {
        $response = $this->refresh($this->tokenFrom(90));

        $response->assertOk();
        $this->assertNotEmpty($response->json('data.token'));
        $this->assertSame($this->user->id, $response->json('data.user.id'));
    }

    public function test_despues_de_dos_semanas_hay_que_volver_a_entrar(): void
    {
        $this->refresh($this->tokenFrom((int) config('jwt.refresh_ttl') + 5))->assertUnauthorized();
    }

    public function test_un_usuario_desactivado_no_la_renueva(): void
    {
        $token = $this->tokenFrom(90);
        $this->user->forceFill(['is_active' => false])->saveQuietly();

        $this->refresh($token)->assertUnauthorized();
    }

    public function test_una_sesion_cerrada_no_revive(): void
    {
        $token = $this->tokenFrom(10);
        JWTAuth::setToken($token)->invalidate();

        $this->refresh($token)->assertUnauthorized();
    }

    public function test_no_se_renueva_en_otro_negocio(): void
    {
        $this->refresh($this->tokenFrom(90, ['tenant_id' => (string) Str::uuid7()]))->assertUnauthorized();
    }

    public function test_sin_sesion_no_hay_nada_que_renovar(): void
    {
        $this->refresh('no-es-un-token')->assertUnauthorized();
    }
}
