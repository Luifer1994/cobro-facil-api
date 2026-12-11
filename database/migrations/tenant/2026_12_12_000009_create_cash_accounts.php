<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * La caja lleva un saldo por cuenta: el efectivo y las cuentas personales de la persona (p. ej. "Nequi de Jhon", donde el
 * administrador le consigna y desde donde presta o paga).
 *
 * - payment_methods.owner_id: si tiene dueño es una cuenta personal (la plata está en manos de esa persona).
 * - payment_method_user: a quiénes se les muestra un medio del negocio al cobrar (sin nadie asignado, a todos).
 * - cash_session_accounts: por caja y cuenta, la base y al liquidar lo esperado, lo que tenía, lo que entregó (y a qué
 *   cuenta del negocio) y lo que le quedó (base de la siguiente caja en esa cuenta).
 * - cash_session_top_ups.payment_method_id: a qué cuenta llegó la recarga (vacío = efectivo).
 *
 * Las cajas que ya existían quedan con todo en efectivo, como se contaban.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->foreignUuid('owner_id')->nullable()->after('is_system')->constrained('users')->nullOnDelete();
        });

        Schema::create('payment_method_user', function (Blueprint $table) {
            $table->foreignUuid('payment_method_id')->constrained('payment_methods')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['payment_method_id', 'user_id']);
        });

        Schema::create('cash_session_accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('cash_session_id')->constrained('cash_sessions')->cascadeOnDelete();
            $table->foreignUuid('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->unsignedBigInteger('base_amount')->default(0);
            $table->bigInteger('expected')->nullable();
            $table->bigInteger('counted')->nullable();
            $table->bigInteger('delivered')->nullable();
            $table->foreignUuid('delivered_to_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->bigInteger('kept')->nullable();
            $table->timestamps();

            $table->unique(['cash_session_id', 'payment_method_id']);
        });

        Schema::table('cash_session_top_ups', function (Blueprint $table) {
            $table->foreignUuid('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
        });

        $cash = DB::table('payment_methods')->where('is_system', true)->value('id');
        if (! $cash) {
            return;
        }
        DB::table('cash_sessions')->orderBy('opened_at')->get()->each(fn ($session) => DB::table('cash_session_accounts')->insert([
            'id' => (string) Str::uuid7(),
            'cash_session_id' => $session->id,
            'payment_method_id' => $cash,
            'base_amount' => $session->base_amount,
            'expected' => $session->expected_cash,
            'counted' => $session->counted_cash,
            'delivered' => $session->counted_cash,
            'kept' => $session->counted_cash === null ? null : 0,
            'created_at' => $session->created_at,
            'updated_at' => $session->updated_at,
        ]));
    }

    public function down(): void
    {
        Schema::table('cash_session_top_ups', fn (Blueprint $table) => $table->dropConstrainedForeignId('payment_method_id'));
        Schema::dropIfExists('cash_session_accounts');
        Schema::dropIfExists('payment_method_user');
        Schema::table('payment_methods', fn (Blueprint $table) => $table->dropConstrainedForeignId('owner_id'));
    }
};
