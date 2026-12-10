<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Índice central correo → negocio. El login lo consulta antes de abrir la base del negocio,
 * porque el mismo correo puede existir en varios.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_user_emails', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('tenant_id');
            $table->string('email');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'email']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_user_emails');
    }
};
