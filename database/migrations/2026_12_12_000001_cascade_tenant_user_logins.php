<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El índice de accesos (correo o celular → negocio) se borra con el negocio: sin esto quedaban filas de negocios
 * borrados y el login podía ofrecer un negocio que ya no existe.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('tenant_user_logins')->whereNotIn('tenant_id', DB::table('tenants')->select('id'))->delete();

        Schema::table('tenant_user_logins', function (Blueprint $table) {
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tenant_user_logins', fn (Blueprint $table) => $table->dropForeign(['tenant_id']));
    }
};
