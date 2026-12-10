<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Festivos oficiales (base central, para todos los negocios). Salen de la API pública Nager.Date. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('country', 2)->default('CO');
            $table->unsignedSmallInteger('year');
            $table->date('date');
            $table->string('name', 120);
            $table->timestamps();

            $table->unique(['country', 'date']);
            $table->index(['country', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
