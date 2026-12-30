<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** El celular admite 11 dígitos (Brasil). Ensanchar un varchar no reescribe la tabla. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('phone', 15)->nullable()->change());
        Schema::table('clients', function (Blueprint $table) {
            $table->string('phone', 15)->nullable()->change();
            $table->string('reference_phone', 15)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Se queda ancho: achicarlo cortaría números.
    }
};
