<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La tabla de la bitácora (audit_logs), igual en la base central y en la de cada negocio.
 * Nada se borra ni se edita: además del modelo (AuditLog), un trigger de Postgres rechaza UPDATE y DELETE.
 *
 * - user_id + user_name: quién (el nombre se guarda tal cual estaba, por si después cambia o se borra el usuario).
 * - category: el filtro (payments, loans, voids, clients, expenses, cash, config, users, sync).
 * - action: qué pasó, en máquina (payment.created, loan.approved, settings.updated…).
 * - summary / detail: la frase que se lee ("registró un pago de $ 50.000" · "Wilmer Castro · CR-2407").
 * - subject_type + subject_id: sobre qué (para ver la historia de un crédito, un cliente…).
 * - changes: antes y después de lo que cambió ({ campo: { label, from, to } }).
 * - via: app (con señal) · sync (hecho sin señal y subido después) · system (tareas automáticas).
 * - occurred_at: cuándo pasó en la calle (sin señal, la hora del celular); created_at: cuándo llegó al servidor.
 */
class AuditSchema
{
    public static function create(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable();
            $table->string('user_name', 120)->nullable();
            $table->string('category', 20);
            $table->string('action', 40);
            $table->string('summary', 255);
            $table->string('detail', 500)->nullable();
            $table->string('subject_type', 40)->nullable();
            $table->uuid('subject_id')->nullable();
            $table->uuid('collection_route_id')->nullable();
            $table->jsonb('changes')->nullable();
            $table->string('via', 10)->default('app');
            $table->string('ip', 45)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index('occurred_at');
            $table->index(['category', 'occurred_at']);
            $table->index(['user_id', 'occurred_at']);
            $table->index(['collection_route_id', 'occurred_at']);
            $table->index(['subject_type', 'subject_id']);
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION audit_logs_immutable() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'La bitácora no se edita ni se borra';
            END;
            $$ LANGUAGE plpgsql;
            CREATE TRIGGER audit_logs_immutable BEFORE UPDATE OR DELETE ON audit_logs
                FOR EACH ROW EXECUTE FUNCTION audit_logs_immutable();
        SQL);
    }

    public static function drop(): void
    {
        Schema::dropIfExists('audit_logs');
        DB::unprepared('DROP FUNCTION IF EXISTS audit_logs_immutable()');
    }
}
