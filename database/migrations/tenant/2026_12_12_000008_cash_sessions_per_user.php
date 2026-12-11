<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La caja es del usuario, no de la ruta: con una caja abierta cobra, presta y gasta en cualquiera de sus rutas. La ruta
 * queda solo como dato de las cajas viejas. Si alguien tenía varias abiertas (una por ruta), queda abierta la más nueva.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP INDEX IF EXISTS cash_sessions_one_open');

        $open = DB::table('cash_sessions')->where('status', 'open')->orderByDesc('opened_at')->get(['id', 'user_id']);
        $seen = [];
        foreach ($open as $session) {
            if (isset($seen[$session->user_id])) {
                DB::table('cash_sessions')->where('id', $session->id)->update([
                    'status' => 'closed',
                    'closed_at' => now(),
                    'close_note' => 'Cerrada al unir las cajas: ahora hay una sola caja por usuario.',
                    'sync_version' => DB::raw("nextval('sync_version_seq')"),
                ]);
            }
            $seen[$session->user_id] = true;
        }

        Schema::table('cash_sessions', function (Blueprint $table) {
            $table->uuid('collection_route_id')->nullable()->change();
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'sync_version']);
        });
        DB::statement("CREATE UNIQUE INDEX cash_sessions_one_open ON cash_sessions (user_id) WHERE status = 'open'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS cash_sessions_one_open');
        DB::statement("CREATE UNIQUE INDEX cash_sessions_one_open ON cash_sessions (user_id, collection_route_id) WHERE status = 'open'");
        Schema::table('cash_sessions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'status']);
            $table->dropIndex(['user_id', 'sync_version']);
        });
    }
};
