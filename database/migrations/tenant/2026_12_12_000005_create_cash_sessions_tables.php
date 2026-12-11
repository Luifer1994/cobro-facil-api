<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cajas de los cobradores. El administrador abre una caja a un cobrador en una ruta con la base con la que sale; lo que
 * cobra, presta y gasta mientras está abierta cuenta en ella; al liquidar se cuenta el efectivo y se cierra. Puede haber
 * varias el mismo día (turnos partidos). Las recargas de base van en cash_session_top_ups.
 * Al cerrar se guarda la foto de la cuenta (totales, esperado, contado y diferencia): no cambia si después se anula algo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('collection_route_id')->constrained('collection_routes')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('open');
            $table->unsignedBigInteger('base_amount')->default(0);
            $table->timestamp('opened_at');
            $table->foreignUuid('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('open_note', 255)->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignUuid('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('totals')->nullable();
            $table->bigInteger('expected_cash')->nullable();
            $table->bigInteger('counted_cash')->nullable();
            $table->bigInteger('difference')->nullable();
            $table->string('close_note', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'collection_route_id', 'status']);
            $table->index(['collection_route_id', 'opened_at']);
        });
        DB::statement("ALTER TABLE cash_sessions ADD COLUMN sync_version bigint NOT NULL DEFAULT nextval('sync_version_seq')");
        Schema::table('cash_sessions', fn (Blueprint $table) => $table->index(['collection_route_id', 'sync_version']));
        // Una sola caja abierta por cobrador y ruta.
        DB::statement("CREATE UNIQUE INDEX cash_sessions_one_open ON cash_sessions (user_id, collection_route_id) WHERE status = 'open'");

        Schema::create('cash_session_top_ups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('cash_session_id')->constrained('cash_sessions')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('note', 255)->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_session_top_ups');
        Schema::dropIfExists('cash_sessions');
    }
};
