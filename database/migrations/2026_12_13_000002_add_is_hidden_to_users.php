<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Usuarios ocultos: el dueño de la plataforma (root, ver SeedRootAccessService) entra a la plataforma y a cada negocio,
 * pero no sale en listados, conteos, notificaciones ni en la bitácora del negocio, y nadie más lo puede ver ni editar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_hidden')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_hidden');
        });
    }
};
