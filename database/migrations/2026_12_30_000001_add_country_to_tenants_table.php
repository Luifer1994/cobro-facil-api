<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cada negocio tiene país, moneda y zona horaria. Los que ya existen quedan en Colombia. El celular admite 11 dígitos (Brasil). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('country', 2)->default('CO');
            $table->string('currency', 3)->default('COP');
            $table->string('timezone', 40)->default('America/Bogota');
            $table->string('phone', 15)->nullable()->change();
        });
        Schema::table('tenant_user_logins', fn (Blueprint $table) => $table->string('phone', 15)->nullable()->change());
        Schema::table('users', fn (Blueprint $table) => $table->string('phone', 15)->nullable()->change());
    }

    public function down(): void
    {
        // El ancho del celular se queda: achicarlo cortaría números.
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn(['country', 'currency', 'timezone']));
    }
};
