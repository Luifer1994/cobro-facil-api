<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El puntaje del cliente según cómo paga (App\Support\PayScore), guardado para verlo en listados, aprobaciones y sin
 * señal. Se recalcula con cada pago, anulación o "no pagó" y cada noche (las cuotas se vencen sin que pase nada).
 *
 * - pay_score: A (casi siempre a tiempo) · B · C · D (mora frecuente) · null (aún no le vence ninguna cuota).
 * - on_time_pct: % de cuotas vencidas o pagadas que se pagaron el día que tocaba o antes.
 * - max_days_late: el mayor atraso, en días.
 * - overdue_installments: cuotas vencidas sin pagar hoy, en sus créditos activos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('pay_score', 1)->nullable()->index();
            $table->unsignedSmallInteger('on_time_pct')->nullable();
            $table->unsignedSmallInteger('max_days_late')->default(0);
            $table->unsignedSmallInteger('overdue_installments')->default(0);
            $table->timestamp('scored_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['pay_score', 'on_time_pct', 'max_days_late', 'overdue_installments', 'scored_at']);
        });
    }
};
