<?php

use App\Support\AuditSchema;
use Illuminate\Database\Migrations\Migration;

/** Bitácora del negocio: quién hizo qué, cuándo y por qué. Ver App\Support\AuditSchema. */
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
