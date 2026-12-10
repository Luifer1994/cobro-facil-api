<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El índice central ya no es solo correo → negocio: el cobrador entra con su celular.
 * Cada fila es un usuario de un negocio con los dos datos con que puede iniciar sesión.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('tenant_user_emails', 'tenant_user_logins');

        Schema::table('tenant_user_logins', function (Blueprint $table) {
            $table->uuid('user_id')->nullable()->after('tenant_id');
            $table->string('phone', 10)->nullable()->after('email');
            $table->string('email')->nullable()->change();

            $table->unique(['tenant_id', 'user_id']);
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_user_logins', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'user_id']);
            $table->dropIndex(['phone']);
            $table->dropColumn(['user_id', 'phone']);
        });

        Schema::rename('tenant_user_logins', 'tenant_user_emails');
    }
};
