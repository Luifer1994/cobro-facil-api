<?php

use App\Support\AuditSchema;
use Illuminate\Database\Migrations\Migration;

/** Bitácora de la plataforma (negocios, equipo central): la misma tabla que en cada negocio. */
return new class extends Migration
{
    public function up(): void
    {
        AuditSchema::create();
    }

    public function down(): void
    {
        AuditSchema::drop();
    }
};
